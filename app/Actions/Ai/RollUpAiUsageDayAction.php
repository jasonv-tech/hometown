<?php

declare(strict_types=1);

namespace App\Actions\Ai;

use App\Models\AiUsageDaily;
use App\Support\Typed;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Adds up one UTC day of `ai_usage_events` into `ai_usage_daily`, one row per purpose, tenant and user. Running it
 * again for the same day rewrites the same rows, so a retried schedule never counts a day twice.
 * execute(CarbonInterface $day): int rows written
 */
final class RollUpAiUsageDayAction
{
    public function execute(CarbonInterface|string $day): int
    {
        $start = CarbonImmutable::parse($day instanceof CarbonInterface ? $day->toDateString() : $day)->startOfDay();

        $groups = DB::table('ai_usage_events')
            ->where('occurred_at', '>=', $start)
            ->where('occurred_at', '<', $start->addDay())
            ->selectRaw('purpose, COALESCE(api_tenant_id, 0) as tenant, COALESCE(user_id, 0) as uid')
            ->selectRaw('COUNT(*) as calls, SUM(CASE WHEN success = 1 THEN 0 ELSE 1 END) as failed_calls')
            ->selectRaw('SUM(prompt_tokens) as prompt_tokens, SUM(cached_tokens) as cached_tokens')
            ->selectRaw('SUM(completion_tokens) as completion_tokens, SUM(cost_micro_usd) as cost_micro_usd')
            ->groupByRaw('purpose, COALESCE(api_tenant_id, 0), COALESCE(user_id, 0)')
            ->get();

        if ($groups->isEmpty()) {
            return 0;
        }

        AiUsageDaily::upsert(
            $groups->map(fn (object $g): array => [
                'day' => $start->toDateString(),
                'purpose' => $g->purpose,
                'api_tenant_id' => Typed::int($g->tenant),
                'user_id' => Typed::int($g->uid),
                'calls' => Typed::int($g->calls),
                'failed_calls' => Typed::int($g->failed_calls),
                'prompt_tokens' => Typed::int($g->prompt_tokens),
                'cached_tokens' => Typed::int($g->cached_tokens),
                'completion_tokens' => Typed::int($g->completion_tokens),
                'cost_micro_usd' => Typed::int($g->cost_micro_usd),
            ])->all(),
            ['day', 'purpose', 'api_tenant_id', 'user_id'],
            ['calls', 'failed_calls', 'prompt_tokens', 'cached_tokens', 'completion_tokens', 'cost_micro_usd'],
        );

        return $groups->count();
    }
}
