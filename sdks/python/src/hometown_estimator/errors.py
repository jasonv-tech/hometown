# SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
# SPDX-License-Identifier: FSL-1.1-MIT
"""The exceptions the client raises."""

from __future__ import annotations

from dataclasses import dataclass
from typing import TYPE_CHECKING

if TYPE_CHECKING:
    from hometown_estimator._generated.models import FieldError

__all__ = ["APIConnectionError", "ErrorDetails", "HometownError", "WebhookSignatureError"]


@dataclass(frozen=True)
class ErrorDetails:
    """What the client knows about a failed answer when it raises."""

    status: int
    code: str | None
    title: str
    detail: str
    type: str | None
    param: str | None
    errors: tuple[FieldError, ...]
    request_id: str | None
    retry_after: int | None


class HometownError(Exception):
    """The API answered with an error.

    Every code of the catalog has its own subclass, such as InsufficientCreditsError. A code this
    version does not know arrives as a plain HometownError with ``code`` set, so check ``status``.
    """

    def __init__(self, details: ErrorDetails) -> None:
        """Keep every field of the problem document."""
        super().__init__(f"{details.title}: {details.detail}" if details.detail else details.title)
        self.details = details
        """Every field at once, as the client read them."""
        self.status = details.status
        """HTTP status of the answer."""
        self.code = details.code
        """The catalog code, such as ``insufficient_credits``. None when the body was not a problem document."""
        self.title = details.title
        self.detail = details.detail
        self.type = details.type
        """Link to the page that explains the code."""
        self.param = details.param
        """The request field at fault, when there is one."""
        self.errors = details.errors
        """One entry per field on ``validation_failed``; empty otherwise."""
        self.request_id = details.request_id
        """Quote it when you write to support."""
        self.retry_after = details.retry_after
        """Seconds the API asked you to wait, from Retry-After."""

    def __reduce__(self) -> tuple[type[HometownError], tuple[ErrorDetails]]:
        """Pickle with the details, so the error crosses to another process (multiprocessing, task queues)."""
        return (type(self), (self.details,))


class APIConnectionError(Exception):
    """The request never got an answer: the network failed or the timeout stopped it."""


class WebhookSignatureError(Exception):
    """A webhook delivery failed the Hometown-Signature check. Answer it with a 400 and do not act on it."""
