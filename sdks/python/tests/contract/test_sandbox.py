# SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
# SPDX-License-Identifier: FSL-1.1-MIT
"""Every sandbox: entry against a real API with a test key.

The sandbox never calls the model, so it costs nothing. Set HOMETOWN_BASE_URL and HOMETOWN_API_KEY
to run it.
"""

from __future__ import annotations

import json
import os
import time
from pathlib import Path
from typing import TYPE_CHECKING, NotRequired, TypedDict

import pytest

from hometown_estimator import ERRORS_BY_CODE, Hometown, HometownError, NotFoundError

if TYPE_CHECKING:
    from hometown_estimator.types import Estimate


class SandboxCase(TypedDict):
    entry: str
    status: NotRequired[str]
    finishes_as: NotRequired[str]
    error: NotRequired[str]
    http: NotRequired[int]
    retry_after: NotRequired[int]


CASES: list[SandboxCase] = json.loads((Path(__file__).parents[1] / "fixtures/sandbox-cases.json").read_text())["cases"]
BASE_URL = os.environ.get("HOMETOWN_BASE_URL")
API_KEY = os.environ.get("HOMETOWN_API_KEY")

pytestmark = [
    pytest.mark.contract,
    pytest.mark.skipif(BASE_URL is None or API_KEY is None, reason="needs HOMETOWN_BASE_URL and HOMETOWN_API_KEY"),
]


@pytest.fixture
def hometown() -> Hometown:
    return Hometown(API_KEY or "", base_url=BASE_URL or "https://", max_retries=0)


def finished(hometown: Hometown, estimate: Estimate) -> Estimate:
    for _ in range(60):
        if estimate["status"] != "processing":
            break
        time.sleep(0.5)
        estimate = hometown.estimates.retrieve(estimate["id"])
    return estimate


@pytest.mark.parametrize("case", CASES, ids=lambda case: f"sandbox:{case['entry']}")
def test_sandbox_entry(hometown: Hometown, case: SandboxCase) -> None:
    text = f"sandbox:{case['entry']}"
    if "error" in case:
        with pytest.raises(HometownError) as raised:
            hometown.estimates.create({"input": {"text": text}})
        error = raised.value
        assert type(error) is ERRORS_BY_CODE[case["error"]]
        assert error.status == case.get("http")
        assert (error.request_id or "").startswith("req_")
        assert error.retry_after == case.get("retry_after")
        return

    estimate = hometown.estimates.create({"input": {"text": text}})
    assert (estimate["object"], estimate["environment"], estimate["status"]) == ("estimate", "test", case.get("status"))
    if "finishes_as" in case:
        assert finished(hometown, estimate)["status"] == case["finishes_as"]


def test_lists_reads_and_deletes_what_it_created(hometown: Hometown) -> None:
    created = hometown.estimates.create({"input": {"text": "sandbox:priced"}})
    page = hometown.estimates.list(limit=5)
    assert any(estimate["id"] == created["id"] for estimate in page.get("data", []))
    assert hometown.estimates.retrieve(created["id"])["id"] == created["id"]
    hometown.estimates.delete(created["id"])
    with pytest.raises(NotFoundError):
        hometown.estimates.retrieve(created["id"])
