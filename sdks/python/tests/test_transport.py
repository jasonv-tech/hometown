# SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
# SPDX-License-Identifier: FSL-1.1-MIT
from __future__ import annotations

import re
from email.utils import formatdate
from typing import TYPE_CHECKING

import pytest

from hometown_estimator import API_VERSION, SDK_VERSION, APIConnectionError, Hometown, RateLimitedError
from hometown_estimator.errors import HometownError
from tests.fake_send import FakeSend, client, problem

if TYPE_CHECKING:
    from hometown_estimator.types import Message

PRICED = {"id": "est_1", "object": "estimate", "status": "priced", "environment": "test", "created_at": "2026-10-10"}
LIST = {"object": "list", "data": [], "has_more": False}


def test_every_request_carries_the_key_the_pinned_version_and_the_client() -> None:
    fake = FakeSend().answer(200, PRICED)
    client(fake).estimates.retrieve("est_1")

    request = fake.sent[0]
    assert request.method == "GET"
    assert request.url == "https://api.example.test/v1/estimates/est_1"
    assert request.headers["Authorization"] == "Bearer hw_test_example"
    assert request.headers["Hometown-Version"] == API_VERSION
    assert request.headers["User-Agent"] == f"hometown-estimator-python/{SDK_VERSION}"
    assert request.headers["Accept"] == "application/json"
    assert "Content-Type" not in request.headers
    assert "Idempotency-Key" not in request.headers


def test_path_parameters_are_encoded_and_unset_query_parameters_left_out() -> None:
    fake = FakeSend().answer(200, LIST).answer(200, LIST)
    hometown = client(fake)
    hometown.records.list("jobs/../x", limit=5)
    hometown.usage.retrieve(from_="2026-10-01", group_by="day")

    assert fake.path(0) == "/v1/records/jobs%2F..%2Fx"
    assert fake.query(0) == "limit=5"
    assert fake.query(1) == "from=2026-10-01&group_by=day"


def test_204_returns_none() -> None:
    fake = FakeSend().answer(204)
    hometown = client(fake)
    hometown.estimates.delete("est_1")
    assert fake.sent[0].method == "DELETE"


@pytest.mark.parametrize(("api_key", "base_url"), [("", "https://api.example.test"), ("k", "file:///etc/passwd")])
def test_bad_options_fail_before_sending(api_key: str, base_url: str) -> None:
    with pytest.raises(ValueError, match=r"api_key|base_url"):
        Hometown(api_key, base_url=base_url)


def test_each_create_gets_a_fresh_idempotency_key_with_the_json_body() -> None:
    fake = FakeSend().answer(200, PRICED).answer(200, PRICED)
    hometown = client(fake)
    hometown.estimates.create({"input": {"text": "Paint a bedroom"}})
    hometown.estimates.create({"input": {"text": "Paint a bedroom"}})

    first, second = (request.headers["Idempotency-Key"] for request in fake.sent)
    assert re.fullmatch(r"[0-9a-f-]{36}", first)
    assert first != second
    assert fake.sent[0].headers["Content-Type"] == "application/json"
    assert fake.body(0) == {"input": {"text": "Paint a bedroom"}}


def test_the_idempotency_key_you_pass_is_sent_on_create_follow_up_and_new_customers() -> None:
    fake = FakeSend().answer(200, PRICED).answer(200, PRICED).answer(201, {"id": "cus_1"})
    hometown = client(fake)
    hometown.estimates.create({"input": {"text": "x"}}, idempotency_key="order-1")
    messages: list[Message] = [{"role": "customer", "content": "About 100 feet"}]
    hometown.estimates.follow_up("est_1", {"input": {"messages": messages}}, idempotency_key="order-2")
    hometown.customers.create({"external_id": "crm-1"}, idempotency_key="order-3")

    assert [request.headers["Idempotency-Key"] for request in fake.sent] == ["order-1", "order-2", "order-3"]


def test_429_and_503_wait_retry_after_and_keep_the_idempotency_key(slept: list[float]) -> None:
    fake = (
        FakeSend()
        .answer(429, problem("rate_limited", 429), {"Retry-After": "3"})
        .answer(503, problem("model_unavailable", 503), {"Retry-After": "2"})
        .answer(200, PRICED)
    )
    estimate = client(fake).estimates.create({"input": {"text": "x"}})

    assert estimate["status"] == "priced"
    assert slept == [3, 2]
    assert len(fake.sent) == 3
    assert len({request.headers["Idempotency-Key"] for request in fake.sent}) == 1


def test_retries_stop_after_max_retries() -> None:
    fake = FakeSend()
    for _ in range(2):
        fake.answer(429, problem("rate_limited", 429), {"Retry-After": "0"})
    with pytest.raises(RateLimitedError):
        client(fake, max_retries=1).tasks.list()
    assert len(fake.sent) == 2


def test_no_retry_without_retry_after_past_max_retry_wait_or_on_other_statuses(slept: list[float]) -> None:
    fake = (
        FakeSend()
        .answer(503, problem("service_unavailable", 503))
        .answer(429, problem("daily_quota_reached", 429), {"Retry-After": "3600"})
        .answer(500, problem("internal_error", 500), {"Retry-After": "0"})
    )
    hometown = client(fake)
    for _ in range(3):
        with pytest.raises(HometownError):
            hometown.balance.retrieve()
    assert len(fake.sent) == 3
    assert slept == []


def test_retry_after_as_an_http_date() -> None:
    fake = (
        FakeSend()
        .answer(429, problem("rate_limited", 429), {"Retry-After": formatdate(usegmt=True)})
        .answer(200, {"object": "balance"})
    )
    client(fake).balance.retrieve()
    assert len(fake.sent) == 2


def test_a_network_failure_is_an_api_connection_error_with_its_cause() -> None:
    cause = ConnectionRefusedError("refused")
    fake = FakeSend().fail(cause)
    with pytest.raises(APIConnectionError, match="failed") as raised:
        client(fake).account.retrieve()
    assert raised.value.__cause__ is cause


def test_a_timeout_says_so() -> None:
    fake = FakeSend().fail(TimeoutError())
    with pytest.raises(APIConnectionError, match="timed out after 120 seconds"):
        client(fake).account.retrieve()
