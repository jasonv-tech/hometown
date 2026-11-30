# SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
# SPDX-License-Identifier: FSL-1.1-MIT
"""Sends one operation, with the headers, retries and errors every call shares."""

from __future__ import annotations

import http.client
import json
import re
import time
import urllib.error
import urllib.parse
import uuid
from dataclasses import dataclass, field, replace
from datetime import UTC
from email.utils import parsedate_to_datetime
from http import HTTPStatus
from typing import TYPE_CHECKING, Literal, cast

from hometown_estimator import _checks
from hometown_estimator._generated.errors import ERRORS_BY_CODE
from hometown_estimator._generated.version import API_VERSION
from hometown_estimator._version import SDK_VERSION
from hometown_estimator.connection import HttpRequest, HttpResponse
from hometown_estimator.errors import APIConnectionError, ErrorDetails, HometownError

if TYPE_CHECKING:
    from collections.abc import Callable, Mapping

    from hometown_estimator._generated.models import FieldError

_RETRIED_STATUSES = frozenset({HTTPStatus.TOO_MANY_REQUESTS, HTTPStatus.SERVICE_UNAVAILABLE})
_PLACEHOLDER = re.compile(r"\{(\w+)\}")
_SECONDS = re.compile(r"[0-9]+")
_HTTP_DATE = re.compile(r"[A-Za-z]{3}, .+")

QueryValue = str | int | None


@dataclass(frozen=True)
class Options:
    """The client's settings, as Hometown() received them. The key never shows in a repr."""

    api_key: str = field(repr=False)
    base_url: str
    max_retries: int
    max_retry_wait: int
    timeout: float


@dataclass(frozen=True)
class Operation:
    """How a generated resource method describes its call."""

    method: Literal["GET", "POST", "PUT", "PATCH", "DELETE"]
    path: str
    path_params: Mapping[str, str] = field(default_factory=dict)
    query: Mapping[str, QueryValue] = field(default_factory=dict)
    body: object = None
    idempotent: bool = False


class Transport:
    """Shared by every resource of one client."""

    def __init__(
        self,
        options: Options,
        send: Callable[[HttpRequest], HttpResponse],
        sleep: Callable[[float], None],
    ) -> None:
        """Keep the client's settings and how to send and wait."""
        self._options = options
        self._send = send
        self._sleep = sleep

    def request(
        self,
        operation: Operation,
        *,
        idempotency_key: str | None = None,
        timeout: float | None = None,
    ) -> object:
        """Send the operation and return the decoded JSON, or None for 204."""
        request = HttpRequest(
            method=operation.method,
            url=self._url(operation),
            headers=self._headers(operation, idempotency_key),
            body=None if operation.body is None else json.dumps(operation.body).encode(),
            timeout=self._options.timeout if timeout is None else _checks.seconds(timeout),
        )
        attempt = 0
        while True:
            response = self._send_once(request)
            if HTTPStatus.OK <= response.status < HTTPStatus.MULTIPLE_CHOICES:
                return None if response.status == HTTPStatus.NO_CONTENT else _parse_answer(response)
            error = _to_error(response)
            if not self._should_retry(error, attempt):
                raise error
            self._sleep(error.retry_after or 0)
            attempt += 1

    def _should_retry(self, error: HometownError, attempt: int) -> bool:
        wait = error.retry_after
        return (
            error.status in _RETRIED_STATUSES
            and attempt < self._options.max_retries
            and wait is not None
            and wait <= self._options.max_retry_wait
        )

    def _url(self, operation: Operation) -> str:
        def fill(match: re.Match[str]) -> str:
            name = match.group(1)
            return urllib.parse.quote(_checks.path_value(name, operation.path_params.get(name, "")), safe="")

        pairs = [(name, str(value)) for name, value in operation.query.items() if value is not None]
        search = urllib.parse.urlencode(pairs)
        path = _PLACEHOLDER.sub(fill, operation.path)
        return f"{self._options.base_url}{path}{'?' + search if search else ''}"

    def _headers(self, operation: Operation, idempotency_key: str | None) -> dict[str, str]:
        headers = {
            "Authorization": f"Bearer {self._options.api_key}",
            "Accept": "application/json",
            "Hometown-Version": API_VERSION,
            "User-Agent": f"hometown-estimator-python/{SDK_VERSION}",
        }
        if operation.body is not None:
            headers["Content-Type"] = "application/json"
        if operation.idempotent:
            headers["Idempotency-Key"] = _checks.idempotency_key(idempotency_key) or str(uuid.uuid4())
        return headers

    def _send_once(self, request: HttpRequest) -> HttpResponse:
        try:
            return self._send(request)
        except (http.client.HTTPException, OSError, ValueError) as error:
            raise APIConnectionError(_failure(request, error)) from error


def default_sleep(seconds: float) -> None:
    """Wait between retries."""
    time.sleep(seconds)


def _failure(request: HttpRequest, error: Exception) -> str:
    reason = error.reason if isinstance(error, urllib.error.URLError) else error
    if isinstance(reason, TimeoutError):
        return f"The request to {request.url} timed out after {request.timeout:g} seconds."
    return f"The request to {request.url} failed: {reason}"


def _parse_answer(response: HttpResponse) -> object:
    try:
        answer: object = json.loads(response.body)
    except ValueError:
        answer = None
    if not isinstance(answer, dict):
        detail = f"The API answered HTTP {response.status} with a body that is not a JSON object."
        raise HometownError(replace(_empty_problem(response), title="Unreadable answer", detail=detail))
    return answer


def _to_error(response: HttpResponse) -> HometownError:
    problem = _read_problem(response.body)
    code = _string_or_none(problem.get("code"))
    fallback = _empty_problem(response)
    details = replace(
        fallback,
        code=code,
        title=_string_or_none(problem.get("title")) or fallback.title,
        detail=_string_or_none(problem.get("detail")) or "",
        type=_string_or_none(problem.get("type")),
        param=_string_or_none(problem.get("param")),
        errors=_field_errors(problem.get("errors")),
        request_id=_string_or_none(problem.get("request_id")) or fallback.request_id,
    )
    error_class = HometownError if code is None else ERRORS_BY_CODE.get(code, HometownError)
    return error_class(details)


def _empty_problem(response: HttpResponse) -> ErrorDetails:
    return ErrorDetails(
        status=response.status,
        code=None,
        title=f"HTTP {response.status}",
        detail="",
        type=None,
        param=None,
        errors=(),
        request_id=response.headers.get("x-request-id"),
        retry_after=_retry_after(response.headers.get("retry-after")),
    )


def _read_problem(body: bytes) -> dict[str, object]:
    try:
        decoded: object = json.loads(body)
    except ValueError:
        return {}
    return cast("dict[str, object]", decoded) if isinstance(decoded, dict) else {}


def _string_or_none(value: object) -> str | None:
    return value if isinstance(value, str) else None


def _field_errors(value: object) -> tuple[FieldError, ...]:
    if not isinstance(value, list):
        return ()
    entries = cast("list[object]", value)
    return tuple(cast("FieldError", entry) for entry in entries if _is_field_error(entry))


def _is_field_error(entry: object) -> bool:
    if not isinstance(entry, dict):
        return False
    fields = cast("dict[str, object]", entry)
    return all(isinstance(fields.get(name, ""), str) for name in ("param", "code", "detail"))


def _retry_after(header: str | None) -> int | None:
    """Seconds from a Retry-After of either form: whole seconds, or an HTTP date."""
    value = (header or "").strip()
    if _SECONDS.fullmatch(value):
        return int(value)
    if not _HTTP_DATE.fullmatch(value):
        return None
    try:
        at = parsedate_to_datetime(value)
    except (TypeError, ValueError):
        return None
    if at.tzinfo is None:
        at = at.replace(tzinfo=UTC)
    return max(0, int(at.timestamp() - time.time() + 0.999))
