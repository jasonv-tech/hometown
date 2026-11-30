<?php

declare(strict_types=1);

namespace App\Actions\Platform\Anomaly;

use App\Models\Platform\ApiKey;
use App\Models\Platform\ApiRequest;
use Carbon\CarbonImmutable;
use Override;

/** Half or more of at least min_requests calls in the last window_minutes were refused (400 or above, but not 402 or 429). */
final class ErrorRatioRule implements AnomalyRule
{
    #[Override]
    public function name(): string
    {
        return 'error_ratio';
    }

    #[Override]
    public function quietMinutes(): int
    {
        return (int) config('platform.anomaly.error_ratio.window_minutes');
    }

    #[Override]
    public function check(ApiKey $key, CarbonImmutable $now): ?array
    {
        $config = (array) config('platform.anomaly.error_ratio');
        $calls = ApiRequest::withoutGlobalScopes()->where('api_key_id', $key->id)
            ->where('occurred_at', '>', $now->subMinutes((int) $config['window_minutes']))->where('occurred_at', '<=', $now);
        $total = (clone $calls)->count();
        if ($total < (int) $config['min_requests']) {
            return null;
        }

        // Running out of credits or into the rate limit is the account's state, not a stolen key.
        $refused = (clone $calls)->where('status_code', '>=', 400)->whereNotIn('status_code', [402, 429])->count();
        $ratio = $refused / $total;

        return $ratio >= (float) $config['ratio'] ? ['requests' => $total, 'refused' => $refused, 'ratio' => round($ratio, 2)] : null;
    }
}
