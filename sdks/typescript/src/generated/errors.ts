// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT
// Generated from the Hometown API contract 2026-10-05. Do not edit.

import { HometownError } from '../errors.ts';
import type { ErrorInit } from '../errors.ts';

/** API key expired (HTTP 401). */
export class ApiKeyExpiredError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'ApiKeyExpiredError';
  }
}

/** API key invalid (HTTP 401). */
export class ApiKeyInvalidError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'ApiKeyInvalidError';
  }
}

/** API key missing (HTTP 401). */
export class ApiKeyMissingError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'ApiKeyMissingError';
  }
}

/** API key paused (HTTP 403). */
export class ApiKeyPausedError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'ApiKeyPausedError';
  }
}

/** API key revoked (HTTP 401). */
export class ApiKeyRevokedError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'ApiKeyRevokedError';
  }
}

/** Billing profile incomplete (HTTP 422). */
export class BillingProfileIncompleteError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'BillingProfileIncompleteError';
  }
}

/** Content rejected (HTTP 422). */
export class ContentRejectedError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'ContentRejectedError';
  }
}

/** Daily quota reached (HTTP 429). */
export class DailyQuotaReachedError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'DailyQuotaReachedError';
  }
}

/** Event not redeliverable (HTTP 422). */
export class EventNotRedeliverableError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'EventNotRedeliverableError';
  }
}

/** Idempotency conflict (HTTP 409). */
export class IdempotencyConflictError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'IdempotencyConflictError';
  }
}

/** Idempotency key reused (HTTP 422). */
export class IdempotencyKeyReusedError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'IdempotencyKeyReusedError';
  }
}

/** Insufficient credits (HTTP 402). */
export class InsufficientCreditsError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'InsufficientCreditsError';
  }
}

/** Internal error (HTTP 500). */
export class InternalErrorError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'InternalErrorError';
  }
}

/** Invalid request (HTTP 400). */
export class InvalidRequestError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'InvalidRequestError';
  }
}

/** IP address not allowed (HTTP 403). */
export class IpNotAllowedError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'IpNotAllowedError';
  }
}

/** Method not allowed (HTTP 405). */
export class MethodNotAllowedError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'MethodNotAllowedError';
  }
}

/** Estimator unavailable (HTTP 503). */
export class ModelUnavailableError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'ModelUnavailableError';
  }
}

/** Monthly cap reached (HTTP 402). */
export class MonthlyCapReachedError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'MonthlyCapReachedError';
  }
}

/** Not found (HTTP 404). */
export class NotFoundError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'NotFoundError';
  }
}

/** Unknown pack (HTTP 422). */
export class PackUnknownError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'PackUnknownError';
  }
}

/** Payload too large (HTTP 413). */
export class PayloadTooLargeError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'PayloadTooLargeError';
  }
}

/** Plan already active (HTTP 409). */
export class PlanActiveError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'PlanActiveError';
  }
}

/** Rate limited (HTTP 429). */
export class RateLimitedError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'RateLimitedError';
  }
}

/** Records cap reached (HTTP 422). */
export class RecordsCapReachedError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'RecordsCapReachedError';
  }
}

/** Sandbox daily cap reached (HTTP 429). */
export class SandboxDailyCapReachedError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'SandboxDailyCapReachedError';
  }
}

/** Sandbox input on a live key (HTTP 422). */
export class SandboxInputOnLiveError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'SandboxInputOnLiveError';
  }
}

/** Scope missing (HTTP 403). */
export class ScopeMissingError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'ScopeMissingError';
  }
}

/** Service unavailable (HTTP 503). */
export class ServiceUnavailableError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'ServiceUnavailableError';
  }
}

/** Account suspended (HTTP 403). */
export class TenantSuspendedError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'TenantSuspendedError';
  }
}

/** Terms not accepted (HTTP 403). */
export class TermsNotAcceptedError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'TermsNotAcceptedError';
  }
}

/** Live key required (HTTP 403). */
export class TestKeyOnLiveRouteError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'TestKeyOnLiveRouteError';
  }
}

/** Unsupported in region (HTTP 422). */
export class UnsupportedInRegionError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'UnsupportedInRegionError';
  }
}

/** Unsupported media type (HTTP 415). */
export class UnsupportedMediaTypeError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'UnsupportedMediaTypeError';
  }
}

/** Validation failed (HTTP 422). */
export class ValidationFailedError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'ValidationFailedError';
  }
}

/** Webhook endpoint limit reached (HTTP 422). */
export class WebhookEndpointLimitError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'WebhookEndpointLimitError';
  }
}

/** Webhook URL rejected (HTTP 422). */
export class WebhookUrlRejectedError extends HometownError {
  constructor(init: ErrorInit) {
    super(init);
    this.name = 'WebhookUrlRejectedError';
  }
}

/** The typed error for each code of the catalog. A code missing here becomes a plain HometownError. */
export const errorsByCode: Readonly<Record<string, new (init: ErrorInit) => HometownError>> = {
  api_key_expired: ApiKeyExpiredError,
  api_key_invalid: ApiKeyInvalidError,
  api_key_missing: ApiKeyMissingError,
  api_key_paused: ApiKeyPausedError,
  api_key_revoked: ApiKeyRevokedError,
  billing_profile_incomplete: BillingProfileIncompleteError,
  content_rejected: ContentRejectedError,
  daily_quota_reached: DailyQuotaReachedError,
  event_not_redeliverable: EventNotRedeliverableError,
  idempotency_conflict: IdempotencyConflictError,
  idempotency_key_reused: IdempotencyKeyReusedError,
  insufficient_credits: InsufficientCreditsError,
  internal_error: InternalErrorError,
  invalid_request: InvalidRequestError,
  ip_not_allowed: IpNotAllowedError,
  method_not_allowed: MethodNotAllowedError,
  model_unavailable: ModelUnavailableError,
  monthly_cap_reached: MonthlyCapReachedError,
  not_found: NotFoundError,
  pack_unknown: PackUnknownError,
  payload_too_large: PayloadTooLargeError,
  plan_active: PlanActiveError,
  rate_limited: RateLimitedError,
  records_cap_reached: RecordsCapReachedError,
  sandbox_daily_cap_reached: SandboxDailyCapReachedError,
  sandbox_input_on_live: SandboxInputOnLiveError,
  scope_missing: ScopeMissingError,
  service_unavailable: ServiceUnavailableError,
  tenant_suspended: TenantSuspendedError,
  terms_not_accepted: TermsNotAcceptedError,
  test_key_on_live_route: TestKeyOnLiveRouteError,
  unsupported_in_region: UnsupportedInRegionError,
  unsupported_media_type: UnsupportedMediaTypeError,
  validation_failed: ValidationFailedError,
  webhook_endpoint_limit: WebhookEndpointLimitError,
  webhook_url_rejected: WebhookUrlRejectedError,
};
