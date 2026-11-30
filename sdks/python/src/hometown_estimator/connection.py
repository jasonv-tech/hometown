# SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
# SPDX-License-Identifier: FSL-1.1-MIT
"""One HTTP exchange: what the client sends, what comes back, and the standard library sender."""

from __future__ import annotations

import urllib.error
import urllib.request
from dataclasses import dataclass, field
from typing import TYPE_CHECKING
from urllib.parse import urlsplit

if TYPE_CHECKING:
    from collections.abc import Iterable, Mapping

__all__ = ["HttpRequest", "HttpResponse", "send_with_urllib"]


@dataclass(frozen=True)
class HttpRequest:
    """One HTTP request, ready to send. Its headers carry the key, so they never show in a repr."""

    method: str
    url: str
    headers: Mapping[str, str] = field(repr=False)
    body: bytes | None
    timeout: float


@dataclass(frozen=True)
class HttpResponse:
    """One HTTP answer. Header names are lower case."""

    status: int
    headers: Mapping[str, str]
    body: bytes


# Only http and https, and no redirect handler: a 3xx is the answer, since following it would carry the key.
_OPENER = urllib.request.OpenerDirector()
for _handler in (
    urllib.request.ProxyHandler(),
    urllib.request.HTTPHandler(),
    urllib.request.HTTPSHandler(),
    urllib.request.HTTPDefaultErrorHandler(),
    urllib.request.HTTPErrorProcessor(),
):
    _OPENER.add_handler(_handler)


def send_with_urllib(request: HttpRequest) -> HttpResponse:
    """Send with the standard library, following no redirects and opening only http and https.

    Raises:
        ValueError: The URL is not http or https.
        OSError: The connection failed or timed out.
        http.client.HTTPException: The answer broke off or was malformed.

    """
    if urlsplit(request.url).scheme not in {"http", "https"}:
        msg = f"Only http and https URLs are sent, not {request.url!r}."
        raise ValueError(msg)
    # The scheme was just checked, so urllib opens nothing but http and https.
    prepared = urllib.request.Request(  # noqa: S310
        request.url,
        data=request.body,
        headers=dict(request.headers),
        method=request.method,
    )
    try:
        with _OPENER.open(prepared, timeout=request.timeout) as answer:
            return HttpResponse(answer.status, _lower(answer.headers.items()), answer.read())
    except urllib.error.HTTPError as error:
        with error:
            return HttpResponse(error.code, _lower(error.headers.items()), error.read())


def _lower(items: Iterable[tuple[str, str]]) -> dict[str, str]:
    return {name.lower(): value for name, value in items}
