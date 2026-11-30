<?php

declare(strict_types=1);

namespace App\Exceptions\PublicApi;

use App\Models\Platform\ApiCaller;
use App\Models\Platform\ApiTenant;
use App\Support\Ai\AiContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use LogicException;
use RuntimeException;

/**
 * An error of the Estimate API, answered as RFC 9457 problem details. The code is
 * the stable name a client switches on; it is added to and never renamed.
 */
final class Problem extends RuntimeException
{
    /** code => [status, title] */
    public const array CATALOGUE = [
        'invalid_request' => [400, 'Invalid request'],
        'api_key_missing' => [401, 'API key missing'],
        'api_key_invalid' => [401, 'API key invalid'],
        'api_key_revoked' => [401, 'API key revoked'],
        'api_key_expired' => [401, 'API key expired'],
        'oauth_token_invalid' => [401, 'Access token invalid'],
        'oauth_token_expired' => [401, 'Access token expired'],
        'oauth_token_revoked' => [401, 'Access token revoked'],
        'insufficient_credits' => [402, 'Insufficient credits'],
        'monthly_cap_reached' => [402, 'Monthly cap reached'],
        'scope_missing' => [403, 'Scope missing'],
        'tenant_suspended' => [403, 'Account suspended'],
        'terms_not_accepted' => [403, 'Terms not accepted'],
        'ip_not_allowed' => [403, 'IP address not allowed'],
        'api_key_paused' => [403, 'API key paused'],
        'test_key_on_live_route' => [403, 'Live key required'],
        'business_key_not_allowed' => [403, 'Business key not allowed'],
        'business_key_required' => [403, 'Business key required'],
        'sandbox_only' => [403, 'Sandbox only'],
        'not_found' => [404, 'Not found'],
        'method_not_allowed' => [405, 'Method not allowed'],
        'idempotency_conflict' => [409, 'Idempotency conflict'],
        'plan_active' => [409, 'Plan already active'],
        'slot_unavailable' => [409, 'Slot unavailable'],
        'customer_has_jobs' => [409, 'Customer has jobs'],
        'referral_not_open' => [409, 'Referral not open'],
        'payload_too_large' => [413, 'Payload too large'],
        'unsupported_media_type' => [415, 'Unsupported media type'],
        'validation_failed' => [422, 'Validation failed'],
        'idempotency_key_reused' => [422, 'Idempotency key reused'],
        'content_rejected' => [422, 'Content rejected'],
        'sandbox_input_on_live' => [422, 'Sandbox input on a live key'],
        'unsupported_in_region' => [422, 'Unsupported in region'],
        'webhook_url_rejected' => [422, 'Webhook URL rejected'],
        'webhook_endpoint_limit' => [422, 'Webhook endpoint limit reached'],
        'event_not_redeliverable' => [422, 'Event not redeliverable'],
        'records_cap_reached' => [422, 'Records cap reached'],
        'billing_profile_incomplete' => [422, 'Billing profile incomplete'],
        'pack_unknown' => [422, 'Unknown pack'],
        'rate_limited' => [429, 'Rate limited'],
        'daily_quota_reached' => [429, 'Daily quota reached'],
        'sandbox_daily_cap_reached' => [429, 'Sandbox daily cap reached'],
        'internal_error' => [500, 'Internal error'],
        'model_unavailable' => [503, 'Estimator unavailable'],
        'service_unavailable' => [503, 'Service unavailable'],
    ];

    /**
     * @param  array<string, string>  $headers
     * @param  array<string, mixed>  $extra  members beyond the standard ones (errors[] for validation_failed)
     */
    public function __construct(
        public readonly int $status,
        public readonly string $errorCode,
        public readonly string $title,
        string $detail,
        public readonly ?string $param = null,
        public readonly array $headers = [],
        public readonly array $extra = [],
    ) {
        parent::__construct($detail);
    }

    /**
     * @param  array<string, mixed>  $headers  what the response adds, such as Allow or Retry-After
     * @param  array<string, mixed>  $extra
     */
    public static function make(string $code, string $detail, ?string $param = null, array $headers = [], array $extra = []): self
    {
        [$status, $title] = self::CATALOGUE[$code] ?? throw new LogicException("{$code} is not in Problem::CATALOGUE.");

        return new self($status, $code, $title, $detail, $param, array_map(static fn (mixed $value): string => is_scalar($value) ? (string) $value : implode(', ', is_array($value) ? array_filter($value, is_string(...)) : []), $headers), $extra);
    }

    public function render(Request $request): JsonResponse
    {
        return new JsonResponse([
            'type' => config('platform.errors_base').str_replace('_', '-', $this->errorCode),
            'title' => $this->title,
            'status' => $this->status,
            'detail' => $this->getMessage(),
            'instance' => '/'.ltrim($request->path(), '/'),
            'code' => $this->errorCode,
            'param' => $this->param,
            ...$this->extra,
            'request_id' => resolve(AiContext::class)->traceId(),
        ], $this->status, ['Content-Type' => 'application/problem+json', 'Hometown-Version' => $this->version(), ...$this->headers]);
    }

    /** The tenant's version once its key is known; before that, the current one. */
    private function version(): string
    {
        $tenant = ApiCaller::tenantOrNull();

        return ($tenant instanceof ApiTenant ? $tenant->api_version?->format('Y-m-d') : null) ?? config()->string('platform.current_version');
    }
}
