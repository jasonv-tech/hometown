<?php

declare(strict_types=1);

namespace App\Models;

use Override;

/**
 * One day of `ai_usage_events` added up per purpose, tenant and user. Written
 * by `ai:usage:rollup`; `0` in `api_tenant_id` or `user_id` means none.
 *
 * @see database/migrations/2026_09_23_000003_create_ai_usage_daily_table.php
 */
class AiUsageDaily extends AbstractModel
{
    public const UPDATED_AT = null;

    protected $table = 'ai_usage_daily';

    protected $fillable = [
        'day', 'purpose', 'api_tenant_id', 'user_id',
        'calls', 'failed_calls', 'prompt_tokens', 'cached_tokens', 'completion_tokens', 'cost_micro_usd',
    ];

    #[Override]
    protected function casts(): array
    {
        return [
            'day' => 'date',
            'api_tenant_id' => 'integer',
            'user_id' => 'integer',
            'calls' => 'integer',
            'failed_calls' => 'integer',
            'prompt_tokens' => 'integer',
            'cached_tokens' => 'integer',
            'completion_tokens' => 'integer',
            'cost_micro_usd' => 'integer',
        ];
    }
}
