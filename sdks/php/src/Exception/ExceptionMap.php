<?php

// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT
// Generated from the Hometown API contract 2026-10-05. Do not edit.

declare(strict_types=1);

namespace Hometown\Estimator\Exception;

/** The exception for each code of the catalog. A code missing here arrives as a plain HometownException. */
final class ExceptionMap
{
    /** @var array<string, class-string<HometownException>> */
    public const CLASSES = [
        'api_key_expired' => ApiKeyExpiredException::class,
        'api_key_invalid' => ApiKeyInvalidException::class,
        'api_key_missing' => ApiKeyMissingException::class,
        'api_key_paused' => ApiKeyPausedException::class,
        'api_key_revoked' => ApiKeyRevokedException::class,
        'billing_profile_incomplete' => BillingProfileIncompleteException::class,
        'content_rejected' => ContentRejectedException::class,
        'daily_quota_reached' => DailyQuotaReachedException::class,
        'event_not_redeliverable' => EventNotRedeliverableException::class,
        'idempotency_conflict' => IdempotencyConflictException::class,
        'idempotency_key_reused' => IdempotencyKeyReusedException::class,
        'insufficient_credits' => InsufficientCreditsException::class,
        'internal_error' => InternalErrorException::class,
        'invalid_request' => InvalidRequestException::class,
        'ip_not_allowed' => IpNotAllowedException::class,
        'method_not_allowed' => MethodNotAllowedException::class,
        'model_unavailable' => ModelUnavailableException::class,
        'monthly_cap_reached' => MonthlyCapReachedException::class,
        'not_found' => NotFoundException::class,
        'pack_unknown' => PackUnknownException::class,
        'payload_too_large' => PayloadTooLargeException::class,
        'plan_active' => PlanActiveException::class,
        'rate_limited' => RateLimitedException::class,
        'records_cap_reached' => RecordsCapReachedException::class,
        'sandbox_daily_cap_reached' => SandboxDailyCapReachedException::class,
        'sandbox_input_on_live' => SandboxInputOnLiveException::class,
        'scope_missing' => ScopeMissingException::class,
        'service_unavailable' => ServiceUnavailableException::class,
        'tenant_suspended' => TenantSuspendedException::class,
        'terms_not_accepted' => TermsNotAcceptedException::class,
        'test_key_on_live_route' => TestKeyOnLiveRouteException::class,
        'unsupported_in_region' => UnsupportedInRegionException::class,
        'unsupported_media_type' => UnsupportedMediaTypeException::class,
        'validation_failed' => ValidationFailedException::class,
        'webhook_endpoint_limit' => WebhookEndpointLimitException::class,
        'webhook_url_rejected' => WebhookUrlRejectedException::class,
    ];
}
