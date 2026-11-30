# SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
# SPDX-License-Identifier: FSL-1.1-MIT
# Generated from the Hometown API contract 2026-10-05. Do not edit.

"""One exception per code of the error catalog."""

from __future__ import annotations

from types import MappingProxyType
from typing import TYPE_CHECKING, Final

from hometown_estimator.errors import HometownError

if TYPE_CHECKING:
    from collections.abc import Mapping

__all__ = [
    "ERRORS_BY_CODE",
    "ApiKeyExpiredError",
    "ApiKeyInvalidError",
    "ApiKeyMissingError",
    "ApiKeyPausedError",
    "ApiKeyRevokedError",
    "BillingProfileIncompleteError",
    "ContentRejectedError",
    "DailyQuotaReachedError",
    "EventNotRedeliverableError",
    "IdempotencyConflictError",
    "IdempotencyKeyReusedError",
    "InsufficientCreditsError",
    "InternalErrorError",
    "InvalidRequestError",
    "IpNotAllowedError",
    "MethodNotAllowedError",
    "ModelUnavailableError",
    "MonthlyCapReachedError",
    "NotFoundError",
    "PackUnknownError",
    "PayloadTooLargeError",
    "PlanActiveError",
    "RateLimitedError",
    "RecordsCapReachedError",
    "SandboxDailyCapReachedError",
    "SandboxInputOnLiveError",
    "ScopeMissingError",
    "ServiceUnavailableError",
    "TenantSuspendedError",
    "TermsNotAcceptedError",
    "TestKeyOnLiveRouteError",
    "UnsupportedInRegionError",
    "UnsupportedMediaTypeError",
    "ValidationFailedError",
    "WebhookEndpointLimitError",
    "WebhookUrlRejectedError",
]


class ApiKeyExpiredError(HometownError):
    """API key expired (HTTP 401)."""


class ApiKeyInvalidError(HometownError):
    """API key invalid (HTTP 401)."""


class ApiKeyMissingError(HometownError):
    """API key missing (HTTP 401)."""


class ApiKeyPausedError(HometownError):
    """API key paused (HTTP 403)."""


class ApiKeyRevokedError(HometownError):
    """API key revoked (HTTP 401)."""


class BillingProfileIncompleteError(HometownError):
    """Billing profile incomplete (HTTP 422)."""


class ContentRejectedError(HometownError):
    """Content rejected (HTTP 422)."""


class DailyQuotaReachedError(HometownError):
    """Daily quota reached (HTTP 429)."""


class EventNotRedeliverableError(HometownError):
    """Event not redeliverable (HTTP 422)."""


class IdempotencyConflictError(HometownError):
    """Idempotency conflict (HTTP 409)."""


class IdempotencyKeyReusedError(HometownError):
    """Idempotency key reused (HTTP 422)."""


class InsufficientCreditsError(HometownError):
    """Insufficient credits (HTTP 402)."""


class InternalErrorError(HometownError):
    """Internal error (HTTP 500)."""


class InvalidRequestError(HometownError):
    """Invalid request (HTTP 400)."""


class IpNotAllowedError(HometownError):
    """IP address not allowed (HTTP 403)."""


class MethodNotAllowedError(HometownError):
    """Method not allowed (HTTP 405)."""


class ModelUnavailableError(HometownError):
    """Estimator unavailable (HTTP 503)."""


class MonthlyCapReachedError(HometownError):
    """Monthly cap reached (HTTP 402)."""


class NotFoundError(HometownError):
    """Not found (HTTP 404)."""


class PackUnknownError(HometownError):
    """Unknown pack (HTTP 422)."""


class PayloadTooLargeError(HometownError):
    """Payload too large (HTTP 413)."""


class PlanActiveError(HometownError):
    """Plan already active (HTTP 409)."""


class RateLimitedError(HometownError):
    """Rate limited (HTTP 429)."""


class RecordsCapReachedError(HometownError):
    """Records cap reached (HTTP 422)."""


class SandboxDailyCapReachedError(HometownError):
    """Sandbox daily cap reached (HTTP 429)."""


class SandboxInputOnLiveError(HometownError):
    """Sandbox input on a live key (HTTP 422)."""


class ScopeMissingError(HometownError):
    """Scope missing (HTTP 403)."""


class ServiceUnavailableError(HometownError):
    """Service unavailable (HTTP 503)."""


class TenantSuspendedError(HometownError):
    """Account suspended (HTTP 403)."""


class TermsNotAcceptedError(HometownError):
    """Terms not accepted (HTTP 403)."""


class TestKeyOnLiveRouteError(HometownError):
    """Live key required (HTTP 403)."""


class UnsupportedInRegionError(HometownError):
    """Unsupported in region (HTTP 422)."""


class UnsupportedMediaTypeError(HometownError):
    """Unsupported media type (HTTP 415)."""


class ValidationFailedError(HometownError):
    """Validation failed (HTTP 422)."""


class WebhookEndpointLimitError(HometownError):
    """Webhook endpoint limit reached (HTTP 422)."""


class WebhookUrlRejectedError(HometownError):
    """Webhook URL rejected (HTTP 422)."""


ERRORS_BY_CODE: Final[Mapping[str, type[HometownError]]] = MappingProxyType(
    {
        "api_key_expired": ApiKeyExpiredError,
        "api_key_invalid": ApiKeyInvalidError,
        "api_key_missing": ApiKeyMissingError,
        "api_key_paused": ApiKeyPausedError,
        "api_key_revoked": ApiKeyRevokedError,
        "billing_profile_incomplete": BillingProfileIncompleteError,
        "content_rejected": ContentRejectedError,
        "daily_quota_reached": DailyQuotaReachedError,
        "event_not_redeliverable": EventNotRedeliverableError,
        "idempotency_conflict": IdempotencyConflictError,
        "idempotency_key_reused": IdempotencyKeyReusedError,
        "insufficient_credits": InsufficientCreditsError,
        "internal_error": InternalErrorError,
        "invalid_request": InvalidRequestError,
        "ip_not_allowed": IpNotAllowedError,
        "method_not_allowed": MethodNotAllowedError,
        "model_unavailable": ModelUnavailableError,
        "monthly_cap_reached": MonthlyCapReachedError,
        "not_found": NotFoundError,
        "pack_unknown": PackUnknownError,
        "payload_too_large": PayloadTooLargeError,
        "plan_active": PlanActiveError,
        "rate_limited": RateLimitedError,
        "records_cap_reached": RecordsCapReachedError,
        "sandbox_daily_cap_reached": SandboxDailyCapReachedError,
        "sandbox_input_on_live": SandboxInputOnLiveError,
        "scope_missing": ScopeMissingError,
        "service_unavailable": ServiceUnavailableError,
        "tenant_suspended": TenantSuspendedError,
        "terms_not_accepted": TermsNotAcceptedError,
        "test_key_on_live_route": TestKeyOnLiveRouteError,
        "unsupported_in_region": UnsupportedInRegionError,
        "unsupported_media_type": UnsupportedMediaTypeError,
        "validation_failed": ValidationFailedError,
        "webhook_endpoint_limit": WebhookEndpointLimitError,
        "webhook_url_rejected": WebhookUrlRejectedError,
    }
)
"""The exception for each code. A code missing here arrives as a plain HometownError."""
