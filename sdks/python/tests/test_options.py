# SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
# SPDX-License-Identifier: FSL-1.1-MIT
from __future__ import annotations

import http.client
import pickle
import time
import urllib.error
from email.utils import formatdate
from typing import TYPE_CHECKING

import pytest

from hometown_estimator import APIConnectionError, Hometown, HometownError, InsufficientCreditsError
from tests.fake_send import FakeSend, client, problem

if TYPE_CHECKING:
    from hometown_estimator.connection import HttpRequest, HttpResponse


@pytest.mark.parametrize(
    "options",
    [
        {"api_key": ""},
        {"api_key": "hw_test_x\r\nX-Injected: 1"},
        {"base_url": "http://api.example.test/v1"},
        {"base_url": "file:///etc/passwd"},
        {"base_url": "https://api.example.test/v1?x=1"},
        {"base_url": "https://user:pw@api.example.test/v1"},
        {"max_retries": -1},
        {"timeout": 0},
    ],
    ids=[
        "empty key",
        "key with a line break",
        "plain http elsewhere",
        "file url",
        "a query",
        "credentials",
        "negative retries",
        "zero timeout",
    ],
)
def test_wrong_options_fail_before_sending(options: dict[str, object]) -> None:
    arguments: dict[str, object] = {"api_key": "hw_test_example", **options}
    with pytest.raises(ValueError, match=r"api_key|base_url|max_retries|timeout"):
        Hometown(**arguments)  # type: ignore[arg-type]


def test_http_is_accepted_for_localhost_and_a_trailing_slash_is_dropped() -> None:
    fake = FakeSend().answer(200, {})
    Hometown("hw_test_example", base_url="http://localhost:8139/v1/", send=fake).balance.retrieve()
    assert fake.sent[0].url == "http://localhost:8139/v1/balance"


@pytest.mark.parametrize("value", ["", ".", ".."])
def test_an_id_that_would_reach_another_endpoint_is_refused(value: str) -> None:
    fake = FakeSend()
    with pytest.raises(ValueError, match="cannot be"):
        client(fake).customers.list_estimates(value)
    assert fake.sent == []


@pytest.mark.parametrize("key", ["", " order-1", "x" * 65, "order-1\r\nX-Injected: yes"])
def test_a_bad_idempotency_key_is_refused(key: str) -> None:
    fake = FakeSend()
    with pytest.raises(ValueError, match="idempotency_key"):
        client(fake).estimates.create({"input": {"text": "x"}}, idempotency_key=key)
    assert fake.sent == []


def test_a_2xx_body_that_is_not_json_is_a_hometown_error_with_the_request_id() -> None:
    fake = FakeSend().answer(200, "<html>maintenance</html>", {"X-Request-Id": "req_proxy"})
    with pytest.raises(HometownError, match="Unreadable answer") as raised:
        client(fake).balance.retrieve()
    assert raised.value.request_id == "req_proxy"


def test_a_retry_after_that_is_neither_seconds_nor_a_date_is_not_waited_for() -> None:
    fake = FakeSend().answer(429, problem("rate_limited", 429), {"Retry-After": "1.5"})
    with pytest.raises(HometownError) as raised:
        client(fake).balance.retrieve()
    assert raised.value.retry_after is None
    assert len(fake.sent) == 1


def test_an_error_survives_pickling() -> None:
    fake = FakeSend().answer(402, problem("insufficient_credits", 402))
    with pytest.raises(InsufficientCreditsError) as raised:
        client(fake, max_retries=0).balance.retrieve()
    copy = pickle.loads(pickle.dumps(raised.value))  # noqa: S301 -- our own object, pickled in this test
    assert type(copy) is InsufficientCreditsError
    assert (copy.code, copy.request_id) == ("insufficient_credits", "req_01JA0EXAMPLE")


@pytest.mark.parametrize("timeout", [0, -1])
def test_a_per_call_timeout_is_checked_too(timeout: float) -> None:
    fake = FakeSend()
    with pytest.raises(ValueError, match="timeout"):
        client(fake).balance.retrieve(timeout=timeout)
    assert fake.sent == []


def test_an_empty_200_is_unreadable_only_204_answers_nothing() -> None:
    fake = FakeSend().answer(200, "")
    with pytest.raises(HometownError, match="Unreadable answer"):
        client(fake).balance.retrieve()


@pytest.mark.parametrize(
    ("failure", "message"),
    [
        (http.client.IncompleteRead(b""), "failed"),
        (urllib.error.URLError(TimeoutError()), "timed out"),
    ],
    ids=["answer cut off", "connect timeout"],
)
def test_failures_below_http_are_api_connection_errors(failure: Exception, message: str) -> None:
    def send(_: HttpRequest) -> HttpResponse:
        raise failure

    with pytest.raises(APIConnectionError, match=message):
        Hometown("hw_test_example", send=send, max_retries=0).balance.retrieve()


def test_a_retry_after_date_without_a_zone_is_read_as_utc(slept: list[float]) -> None:
    soon = formatdate(time.time() + 5, usegmt=True).replace("GMT", "-0000")
    fake = FakeSend().answer(429, problem("rate_limited", 429), {"Retry-After": soon}).answer(200, {})
    client(fake).balance.retrieve()
    assert 3 <= slept[0] <= 6
