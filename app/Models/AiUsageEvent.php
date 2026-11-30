<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use App\Support\Ai\AiCall;
use App\Support\Ai\AiContext;
use App\Support\Ai\AiResponse;
use App\Support\Ai\AiUsage;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Log;
use Override;
use Throwable;

/**
 * One call to the model, written once when it returns and never updated.
 *
 * @see database/migrations/2026_09_23_000002_create_ai_usage_events_table.php
 */
class AiUsageEvent extends AbstractModel
{
    use BelongsToUser;

    public const UPDATED_AT = null;

    protected $fillable = [
        'occurred_at', 'purpose', 'provider', 'model', 'model_version',
        'prompt_tokens', 'cached_tokens', 'completion_tokens', 'cost_micro_usd',
        'latency_ms', 'success', 'error_code',
        'api_tenant_id', 'api_estimate_id', 'user_id', 'company_id', 'chat_thread_id',
        'trace_id', 'request_hash',
    ];

    /**
     * The row of one call, its cost at today's price so a later change never rewrites a past day. Recording never breaks the
     * call it measures: a failure is logged and the caller gets its answer. A null response never got one; the code says why.
     */
    public static function record(AiCall $call, ?AiResponse $response, int $latencyMs, AiContext $context, ?string $errorCode = null): ?self
    {
        try {
            $usage = $response->usage ?? new AiUsage(0, 0, 0);
            if ($errorCode === null && $response instanceof AiResponse && $response->failed()) {
                $errorCode = 'http_'.$response->status();
            }

            $success = $errorCode === null && $response instanceof AiResponse;
            $price = $success ? AiModelPrice::inEffect($call->provider, $call->model(), now()) : null;
            if ($success && ! $price instanceof AiModelPrice) {
                $errorCode = 'price_missing';
                Log::warning('[ai_usage] No price for this model; the call is recorded at zero', ['provider' => $call->provider, 'model' => $call->model()]);
            }

            return self::query()->create([
                'occurred_at' => now(), 'purpose' => $call->purpose->value, 'provider' => $call->provider, 'model' => mb_substr($call->model(), 0, 64),
                'model_version' => $response?->model === null ? null : mb_substr($response->model, 0, 64),
                'prompt_tokens' => max(0, $usage->promptTokens), 'cached_tokens' => max(0, $usage->cachedTokens), 'completion_tokens' => max(0, $usage->completionTokens),
                'cost_micro_usd' => $price instanceof AiModelPrice ? $price->costOf($usage) : 0, 'latency_ms' => max(0, $latencyMs), 'success' => $success, 'error_code' => $errorCode,
                'api_tenant_id' => $context->apiTenantId(), 'user_id' => $context->userId(), 'company_id' => $context->companyId(),
                'chat_thread_id' => $context->chatThreadId(), 'trace_id' => $context->traceId(),
                'request_hash' => hash('sha256', (string) json_encode($call->payload, JSON_INVALID_UTF8_SUBSTITUTE)),
            ]);
        } catch (Throwable $throwable) {
            Log::warning('[ai_usage] Could not record a call', ['purpose' => $call->purpose->value, 'error' => $throwable->getMessage()]);

            return null;
        }
    }

    /** @return BelongsTo<ChatThread, $this> */
    public function chatThread(): BelongsTo
    {
        return $this->belongsTo(ChatThread::class);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'prompt_tokens' => 'integer',
            'cached_tokens' => 'integer',
            'completion_tokens' => 'integer',
            'cost_micro_usd' => 'integer',
            'latency_ms' => 'integer',
            'success' => 'boolean',
            'api_tenant_id' => 'integer',
            'api_estimate_id' => 'integer',
            'user_id' => 'integer',
            'company_id' => 'integer',
            'chat_thread_id' => 'integer',
        ];
    }
}
