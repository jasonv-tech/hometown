<?php

declare(strict_types=1);

namespace App\Console\Commands\Platform;

use App\Actions\Platform\AnomalyDetector;
use App\Models\Platform\ApiKey;
use App\Models\Platform\ApiRequest;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Throwable;

/** Every five minutes: each key that made a call in the last hour, against its own past. */
final class DetectAnomalies extends Command
{
    protected $signature = 'platform:detect-anomalies';

    protected $description = 'Flag API keys whose traffic looks unlike their own past, and pause them when the account asks';

    public function handle(AnomalyDetector $detector): int
    {
        $now = CarbonImmutable::now();
        $active = ApiRequest::withoutGlobalScopes()->where('occurred_at', '>', $now->subHour())->whereNotNull('api_key_id')->distinct()->pluck('api_key_id');
        $fired = 0;
        ApiKey::query()->whereIn('id', $active)->whereNull('revoked_at')->whereNull('paused_at')->with('tenant')
            ->each(function (ApiKey $key) use ($detector, $now, &$fired): void {
                // One key that cannot be read (a bad time zone) never stops the others.
                try {
                    $fired += count($detector->inspect($key, $now));
                } catch (Throwable $throwable) {
                    report($throwable);
                }
            });
        $this->info("Checked {$active->count()} key(s); {$fired} anomaly(ies).");

        return self::SUCCESS;
    }
}
