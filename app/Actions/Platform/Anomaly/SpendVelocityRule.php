<?php

declare(strict_types=1);

namespace App\Actions\Platform\Anomaly;

use App\Domain\Platform\AnomalyBaseline;
use App\Models\Platform\ApiKey;
use App\Models\Platform\ApiRequest;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Credits spent in the last hour, against the key's own hours over the past week: it fires at
 * min_credits or more when that is also more than p95_multiplier times the key's 95th percentile.
 */
final class SpendVelocityRule implements AnomalyRule
{
    #[Override]
    public function name(): string
    {
        return 'spend_velocity';
    }

    #[Override]
    public function quietMinutes(): int
    {
        return (int) config('platform.anomaly.spend_velocity.window_minutes');
    }

    #[Override]
    public function check(ApiKey $key, CarbonImmutable $now): ?array
    {
        $config = (array) config('platform.anomaly.spend_velocity');
        $windowStart = $now->subMinutes((int) $config['window_minutes']);
        $spent = (int) $this->requests($key)->where('occurred_at', '>', $windowStart)->where('occurred_at', '<=', $now)->sum('credits_charged');
        if ($spent < (int) $config['min_credits']) {
            return null;
        }

        $p95 = AnomalyBaseline::p95($this->hourlyCredits($key, $windowStart->subDays((int) $config['baseline_days']), $windowStart));
        if ($spent <= (float) $config['p95_multiplier'] * $p95) {
            return null;
        }

        return ['credits' => $spent, 'p95' => $p95, 'window_minutes' => (int) $config['window_minutes']];
    }

    /**
     * Credits in each hour between two moments that spent any.
     *
     * @return list<int>
     */
    private function hourlyCredits(ApiKey $key, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $hours = max(1, (int) ceil($from->diffInMinutes($to) / 60));
        $buckets = array_fill(0, $hours, 0);
        $rows = $this->requests($key)->where('occurred_at', '>', $from)->where('occurred_at', '<=', $to)->where('credits_charged', '>', 0)->get(['occurred_at', 'credits_charged']);
        foreach ($rows as $row) {
            $bucket = min($hours - 1, (int) floor($from->diffInMinutes($row->occurred_at) / 60));
            $buckets[$bucket] = ($buckets[$bucket] ?? 0) + (int) $row->credits_charged;
        }

        // The hours the key worked: a key that runs one batch a day is judged by its batches.
        return array_values(array_filter($buckets, static fn (int $credits): bool => $credits > 0));
    }

    /** @return Builder<ApiRequest> */
    private function requests(ApiKey $key): Builder
    {
        return ApiRequest::withoutGlobalScopes()->where('api_key_id', $key->id);
    }
}
