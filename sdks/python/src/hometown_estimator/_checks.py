# SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
# SPDX-License-Identifier: FSL-1.1-MIT
"""Checks on what the caller passes, before anything is sent."""

from __future__ import annotations

import re
from urllib.parse import urlsplit

_PRINTABLE_KEY = re.compile(r"[\x21-\x7e]+")
_IDEMPOTENCY_KEY = re.compile(r"[\x21-\x7e](?:[\x20-\x7e]{0,62}[\x21-\x7e])?")
_LOOPBACK = frozenset({"localhost", "127.0.0.1", "::1"})


def api_key(value: str) -> str:
    """A secret key without spaces or line breaks."""
    if not _PRINTABLE_KEY.fullmatch(value):
        msg = "api_key is empty or has spaces. Pass the secret key from the dashboard, hw_test_... or hw_live_...."
        raise ValueError(msg)
    return value


def base_url(value: str) -> str:
    """An https URL, or http to this machine only, without credentials, query, fragment or trailing slash."""
    parts = urlsplit(value)
    plain = bool(parts.netloc) and not (parts.query or parts.fragment or parts.username or parts.password)
    secure = parts.scheme == "https" or (parts.scheme == "http" and parts.hostname in _LOOPBACK)
    if not (plain and secure):
        msg = f"base_url must be an https URL (http only for localhost), not {value!r}."
        raise ValueError(msg)
    return value.rstrip("/")


def limits(max_retries: int, max_retry_wait: int, timeout: float) -> None:
    """Retry counts of 0 or more and a timeout above 0."""
    if max_retries < 0 or max_retry_wait < 0:
        msg = "max_retries and max_retry_wait must be 0 or more."
        raise ValueError(msg)
    seconds(timeout)


def seconds(timeout: float) -> float:
    """A timeout above 0: urllib reads 0 as "do not wait at all"."""
    if not timeout > 0:
        msg = "timeout must be more than 0 seconds."
        raise ValueError(msg)
    return timeout


def path_value(name: str, value: str) -> str:
    """A path value that stays in its own segment: "." and ".." would reach another endpoint."""
    if value in {"", ".", ".."}:
        msg = f'{name} is required and cannot be "", "." or "..".'
        raise ValueError(msg)
    return value


def idempotency_key(value: str | None) -> str | None:
    """An Idempotency-Key the API accepts: 1 to 64 printable characters, with no space at either end."""
    if value is not None and not _IDEMPOTENCY_KEY.fullmatch(value):
        msg = "idempotency_key must be 1 to 64 printable characters, with no space at either end."
        raise ValueError(msg)
    return value
