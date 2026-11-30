# SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
# SPDX-License-Identifier: FSL-1.1-MIT
"""A send function that answers from a queue and records what it was sent."""

from __future__ import annotations

import json
from collections import deque
from typing import TYPE_CHECKING
from urllib.parse import urlsplit

from hometown_estimator import Hometown
from hometown_estimator.connection import HttpRequest, HttpResponse

if TYPE_CHECKING:
    from collections.abc import Mapping


class FakeSend:
    def __init__(self) -> None:
        self.sent: list[HttpRequest] = []
        self._answers: deque[HttpResponse | OSError] = deque()

    def answer(self, status: int, body: object = None, headers: Mapping[str, str] | None = None) -> FakeSend:
        raw = b"" if body is None else body.encode() if isinstance(body, str) else json.dumps(body).encode()
        lowered = {name.lower(): value for name, value in (headers or {}).items()}
        self._answers.append(HttpResponse(status, {"content-type": "application/json", **lowered}, raw))
        return self

    def fail(self, error: OSError) -> FakeSend:
        self._answers.append(error)
        return self

    def __call__(self, request: HttpRequest) -> HttpResponse:
        self.sent.append(request)
        answer = self._answers.popleft()
        if isinstance(answer, OSError):
            raise answer
        return answer

    def path(self, index: int) -> str:
        return urlsplit(self.sent[index].url).path

    def query(self, index: int) -> str:
        return urlsplit(self.sent[index].url).query

    def body(self, index: int) -> object:
        raw = self.sent[index].body
        return None if raw is None else json.loads(raw)


def client(fake: FakeSend, **options: int) -> Hometown:
    return Hometown("hw_test_example", base_url="https://api.example.test/v1", send=fake, **options)


def problem(code: str, status: int, **extra: object) -> dict[str, object]:
    return {
        "type": f"https://developers.wfskills.com/errors/{code}",
        "title": "Title",
        "status": status,
        "detail": f"Detail of {code}.",
        "code": code,
        "request_id": "req_01JA0EXAMPLE",
        **extra,
    }
