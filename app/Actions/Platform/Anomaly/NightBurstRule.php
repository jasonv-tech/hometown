<?php

declare(strict_types=1);

namespace App\Actions\Platform\Anomaly;

use App\Domain\Platform\AnomalyBaseline;
use App\Models\Platform\ApiKey;
use App\Models\Platform\ApiRequest;
use Carbon\CarbonImmutable;
use Override;

/**
 * Calls made between from and to in the account's time zone tonight, against the same hours of the
 * past week: min_requests or more and over multiplier times the usual night.
 */
final class NightBurstRule implements AnomalyRule
{
    private const int BASELINE_NIGHTS = 7;

    #[Override]
    public function name(): string
    {
        return 'night_burst';
    }

    #[Override]
    public function quietMinutes(): int
    {
        return 24 * 60;
    }

    #[Override]
    public function check(ApiKey $key, CarbonImmutable $now): ?array
    {
        $config = (array) config('platform.anomaly.night_burst');
        $local = $now->setTimezone($key->tenant->timezone ?? 'UTC');
        [$start, $end] = $this->night($local, (string) $config['from'], (string) $config['to']);
        if ($local < $start || $local >= $end) {
            return null;
        }

        $tonight = $this->count($key, $start, $local);
        if ($tonight < (int) $config['min_requests']) {
            return null;
        }

        $usual = [];
        for ($night = 1; $night <= self::BASELINE_NIGHTS; $night++) {
            $usual[] = $this->count($key, $start->subDays($night), $end->subDays($night));
        }

        $mean = AnomalyBaseline::mean($usual);
        if ($tonight <= (float) $config['multiplier'] * $mean) {
            return null;
        }

        return ['requests' => $tonight, 'usual' => round($mean, 1)];
    }

    /** @return array{CarbonImmutable, CarbonImmutable} */
    private function night(CarbonImmutable $local, string $from, string $to): array
    {
        return [$local->setTimeFromTimeString($from), $local->setTimeFromTimeString($to)];
    }

    private function count(ApiKey $key, CarbonImmutable $from, CarbonImmutable $to): int
    {
        return ApiRequest::withoutGlobalScopes()->where('api_key_id', $key->id)
            ->where('occurred_at', '>=', $from->utc())->where('occurred_at', '<', $to->utc())->count();
    }
}
