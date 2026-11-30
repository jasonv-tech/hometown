# SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
# SPDX-License-Identifier: FSL-1.1-MIT
from __future__ import annotations

import hashlib
import hmac
import json
from pathlib import Path

import pytest

from hometown_estimator import WebhookSignatureError, verify_webhook

# A delivery the API signed, with both secrets of a rotation.
VECTOR = json.loads((Path(__file__).parent / "fixtures/webhook-signature.json").read_text())
NOW = VECTOR["timestamp"] + 10


def test_the_current_secret_verifies_and_returns_the_event() -> None:
    event = verify_webhook(VECTOR["payload"], VECTOR["header"], VECTOR["secret"], now=NOW)
    assert (event["id"], event["type"]) == ("evt_01JA0F3W9K2M7X5N8Q4R6T1V0Z", "estimate.completed")


def test_the_previous_secret_verifies_during_a_rotation_with_raw_bytes() -> None:
    event = verify_webhook(VECTOR["payload"].encode(), VECTOR["header"], VECTOR["previous_secret"], now=NOW)
    assert event["object"] == "event"


@pytest.mark.parametrize(
    ("payload", "header", "secret", "now"),
    [
        pytest.param(VECTOR["payload"] + " ", VECTOR["header"], VECTOR["secret"], NOW, id="altered body"),
        pytest.param(VECTOR["payload"], VECTOR["header"], "hwsec_" + "0" * 48, NOW, id="another secret"),
        pytest.param(VECTOR["payload"], VECTOR["header"], VECTOR["secret"], NOW + 300, id="past the tolerance"),
        pytest.param(VECTOR["payload"], None, VECTOR["secret"], NOW, id="missing header"),
        pytest.param(VECTOR["payload"], f"t={VECTOR['timestamp']}", VECTOR["secret"], NOW, id="no v1"),
    ],
)
def test_a_bad_delivery_is_rejected(payload: str, header: str | None, secret: str, now: int) -> None:
    with pytest.raises(WebhookSignatureError):
        verify_webhook(payload, header, secret, now=now)


def test_a_tolerance_of_its_own_applies_both_ways_in_time() -> None:
    with pytest.raises(WebhookSignatureError):
        verify_webhook(VECTOR["payload"], VECTOR["header"], VECTOR["secret"], now=NOW + 60, tolerance=30)
    with pytest.raises(WebhookSignatureError):
        verify_webhook(VECTOR["payload"], VECTOR["header"], VECTOR["secret"], now=VECTOR["timestamp"] - 400)
    assert verify_webhook(VECTOR["payload"], VECTOR["header"], VECTOR["secret"], now=NOW + 500, tolerance=600)


@pytest.mark.parametrize(
    "header", ["t=\u00b9,v1=abc", "t=1791645845,v1=\u00e9"], ids=["non-ascii digit", "non-ascii v1"]
)
def test_hostile_headers_are_refused_not_crashed_on(header: str) -> None:
    with pytest.raises(WebhookSignatureError):
        verify_webhook(VECTOR["payload"], header, VECTOR["secret"], now=NOW)


def test_an_empty_secret_is_refused() -> None:
    with pytest.raises(ValueError, match="secret"):
        verify_webhook(VECTOR["payload"], VECTOR["header"], "", now=NOW)


def test_a_signed_body_that_is_not_an_event_is_refused() -> None:
    timestamp = VECTOR["timestamp"]
    signature = hmac.new(VECTOR["secret"].encode(), f"{timestamp}.[1]".encode(), hashlib.sha256).hexdigest()
    with pytest.raises(WebhookSignatureError, match="not an event"):
        verify_webhook("[1]", f"t={timestamp},v1={signature}", VECTOR["secret"], now=NOW)


def test_a_signed_body_that_is_not_json_is_refused() -> None:
    timestamp = VECTOR["timestamp"]
    signature = hmac.new(VECTOR["secret"].encode(), f"{timestamp}.not json".encode(), hashlib.sha256).hexdigest()
    with pytest.raises(WebhookSignatureError, match="not JSON"):
        verify_webhook("not json", f"t={timestamp},v1={signature}", VECTOR["secret"], now=NOW)
