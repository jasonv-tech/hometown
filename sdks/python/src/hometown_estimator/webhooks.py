# SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
# SPDX-License-Identifier: FSL-1.1-MIT
"""The receiver's side of Hometown-Signature."""

from __future__ import annotations

import hashlib
import hmac
import json
import re
import time
from typing import TYPE_CHECKING, cast

from hometown_estimator.errors import WebhookSignatureError

if TYPE_CHECKING:
    from hometown_estimator._generated.models import Event

__all__ = ["verify_webhook"]

# ASCII only: a non-ASCII digit or letter would make int() or compare_digest raise instead of refusing.
_DIGITS = re.compile(r"[0-9]+")
_HEX = re.compile(r"[0-9a-f]+")


def verify_webhook(
    payload: str | bytes,
    header: str | None,
    secret: str,
    *,
    tolerance: int = 300,
    now: int | None = None,
) -> Event:
    """Check the Hometown-Signature header of a webhook delivery and return the event.

    Pass the body exactly as it arrived, before any JSON parsing, and the endpoint's secret.

    Args:
        payload: The raw request body.
        header: The Hometown-Signature header.
        secret: The endpoint's secret, ``hwsec_...``.
        tolerance: Seconds a delivery stays valid after its timestamp.
        now: The current time in Unix seconds. Leave it out outside tests.

    Raises:
        ValueError: The secret is empty.
        WebhookSignatureError: No signature matches, or the timestamp is outside the tolerance.

    """
    if not secret:
        msg = "secret is empty. Pass the endpoint secret from the dashboard, hwsec_...."
        raise ValueError(msg)
    body = payload.encode() if isinstance(payload, str) else payload
    timestamp, signatures = _parse(header or "")
    current = int(time.time()) if now is None else now
    if abs(current - timestamp) > tolerance:
        msg = "The delivery's timestamp is outside the tolerance. Check that your clock is right."
        raise WebhookSignatureError(msg)

    expected = hmac.new(secret.encode(), f"{timestamp}.".encode() + body, hashlib.sha256).hexdigest()
    if not any(hmac.compare_digest(signature, expected) for signature in signatures):
        msg = "No signature matches. Check the secret and that the body was not changed."
        raise WebhookSignatureError(msg)
    try:
        event: object = json.loads(body)
    except ValueError as error:
        msg = "The signed body is not JSON."
        raise WebhookSignatureError(msg) from error
    if not isinstance(event, dict):
        msg = "The signed body is not an event."
        raise WebhookSignatureError(msg)
    return cast("Event", event)


def _parse(header: str) -> tuple[int, list[str]]:
    timestamp: int | None = None
    signatures: list[str] = []
    for part in header.split(","):
        name, _, value = part.strip().partition("=")
        if name == "t" and _DIGITS.fullmatch(value):
            timestamp = int(value)
        elif name == "v1" and _HEX.fullmatch(value):
            signatures.append(value)
    if timestamp is None or not signatures:
        msg = "The Hometown-Signature header is missing or malformed."
        raise WebhookSignatureError(msg)
    return timestamp, signatures
