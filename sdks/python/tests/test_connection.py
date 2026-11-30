# SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
# SPDX-License-Identifier: FSL-1.1-MIT
from __future__ import annotations

import json
import threading
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from typing import TYPE_CHECKING, ClassVar

import pytest

from hometown_estimator import APIConnectionError, Hometown
from hometown_estimator.connection import HttpRequest, send_with_urllib

if TYPE_CHECKING:
    from collections.abc import Iterator


class _Api(BaseHTTPRequestHandler):
    """A tiny local API: /ok answers JSON, /error a problem, /moved a redirect elsewhere."""

    seen_authorization: ClassVar[list[str | None]] = []

    def do_GET(self) -> None:
        _Api.seen_authorization.append(self.headers.get("Authorization"))
        if self.path.endswith("/moved"):
            self.send_response(302)
            self.send_header("Location", "http://127.0.0.1:9/elsewhere")
            self.end_headers()
            return
        status, body = (
            (402, {"code": "insufficient_credits", "title": "Insufficient credits", "request_id": "req_1"})
            if self.path.endswith("/error")
            else (200, {"object": "balance"})
        )
        raw = json.dumps(body).encode()
        self.send_response(status)
        self.send_header("Content-Type", "application/json")
        self.send_header("X-Request-Id", "req_header")
        self.send_header("Content-Length", str(len(raw)))
        self.end_headers()
        self.wfile.write(raw)

    def log_message(self, format: str, *args: object) -> None:  # noqa: A002 -- the name http.server uses
        """Keep the test output quiet."""


@pytest.fixture
def api() -> Iterator[str]:
    server = ThreadingHTTPServer(("127.0.0.1", 0), _Api)
    thread = threading.Thread(target=server.serve_forever, daemon=True)
    thread.start()
    yield f"http://127.0.0.1:{server.server_address[1]}"
    server.shutdown()


def test_an_answer_comes_back_with_lower_case_headers(api: str) -> None:
    response = send_with_urllib(HttpRequest("GET", f"{api}/ok", {"Authorization": "Bearer k"}, None, 5))
    assert response.status == 200
    assert response.headers["x-request-id"] == "req_header"
    assert json.loads(response.body) == {"object": "balance"}


def test_an_error_status_is_an_answer_too(api: str) -> None:
    response = send_with_urllib(HttpRequest("GET", f"{api}/error", {}, None, 5))
    assert response.status == 402


def test_a_redirect_is_not_followed_so_the_key_stays_here(api: str) -> None:
    _Api.seen_authorization.clear()
    response = send_with_urllib(HttpRequest("GET", f"{api}/moved", {"Authorization": "Bearer k"}, None, 5))
    assert response.status == 302
    assert _Api.seen_authorization == ["Bearer k"]


def test_the_client_end_to_end_over_http(api: str) -> None:
    hometown = Hometown("hw_test_example", base_url=f"{api}/v1", max_retries=0)
    assert hometown.balance.retrieve() == {"object": "balance"}


def test_a_refused_connection_is_an_api_connection_error() -> None:
    with pytest.raises(APIConnectionError, match="failed"):
        Hometown("hw_test_example", base_url="http://127.0.0.1:9/v1", max_retries=0).balance.retrieve()


def test_the_key_never_shows_in_a_repr() -> None:
    request = HttpRequest("GET", "https://api.example.test", {"Authorization": "Bearer hw_live_secret"}, None, 1)
    assert "hw_live_secret" not in repr(request)


def test_only_http_and_https_are_sent() -> None:
    with pytest.raises(ValueError, match="Only http and https"):
        send_with_urllib(HttpRequest("GET", "ftp://example.test/x", {}, None, 1))
