# SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
# SPDX-License-Identifier: FSL-1.1-MIT
"""The client."""

from __future__ import annotations

from typing import TYPE_CHECKING

from hometown_estimator import _checks
from hometown_estimator._generated.resources import Resources
from hometown_estimator._transport import Options, Transport, default_sleep
from hometown_estimator.connection import send_with_urllib

if TYPE_CHECKING:
    from collections.abc import Callable

    from hometown_estimator.connection import HttpRequest, HttpResponse

__all__ = ["Hometown"]


class Hometown(Resources):
    """The Hometown Estimate API client.

    >>> hometown = Hometown(os.environ["HOMETOWN_API_KEY"])  # doctest: +SKIP
    >>> estimate = hometown.estimates.create({"input": {"text": "Paint a 12 by 14 ft bedroom"}})  # doctest: +SKIP
    """

    def __init__(
        self,
        api_key: str,
        *,
        base_url: str = "https://api.wfskills.com/v1",
        max_retries: int = 2,
        max_retry_wait: int = 60,
        timeout: float = 120.0,
        send: Callable[[HttpRequest], HttpResponse] | None = None,
    ) -> None:
        """Create a client.

        Args:
            api_key: Your secret key, ``hw_test_...`` for the sandbox and test data, ``hw_live_...`` for real estimates.
            base_url: Where the API lives: https, or http to localhost only.
            max_retries: How many times a 429 or 503 that carries Retry-After is retried.
            max_retry_wait: A Retry-After longer than this many seconds is not waited for; the error is raised.
            timeout: Seconds to wait at each step of an attempt: connecting, and each read of the answer.
            send: Sends one request (see hometown_estimator.connection). Leave it out to use the standard library.

        """
        _checks.limits(max_retries, max_retry_wait, timeout)
        options = Options(_checks.api_key(api_key), _checks.base_url(base_url), max_retries, max_retry_wait, timeout)
        super().__init__(Transport(options, send or send_with_urllib, default_sleep))
