<?php

declare(strict_types=1);

namespace App\Console\Commands\Platform;

use App\Actions\Credits\ReleaseStaleHoldsAction;
use App\Actions\Platform\FailApiEstimateAction;
use App\Models\Platform\ApiEstimate;
use App\Services\Platform\PendingPhotos;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Calls that never finished give their credits back: a request whose worker stopped after three minutes,
 * an async estimate still processing when its hold expires (it fails and estimate.failed is sent), and
 * photos left behind by an async estimate that is not processing.
 */
final class ReleaseStaleHolds extends Command
{
    protected $signature = 'platform:release-stale-holds';

    protected $description = 'Give back the credits of API calls that never finished';

    public function handle(ReleaseStaleHoldsAction $release, FailApiEstimateAction $fail, PendingPhotos $photos): int
    {
        $stuck = 0;
        ApiEstimate::query()->withoutGlobalScopes()->where('status', 'processing')
            ->where('created_at', '<', now()->subMinutes((int) config('platform.async.hold_minutes')))
            ->eachById(function (ApiEstimate $estimate) use ($fail, &$stuck): void {
                $stuck += (int) $fail->execute($estimate, 'model_unavailable');
            });

        $released = $release->execute();

        // A folder is listed once: the estimate row is written before its photos, so a new one is never taken for an orphan.
        $folders = $photos->waiting();
        $waiting = array_values(array_filter(ApiEstimate::query()->withoutGlobalScopes()->whereIn('public_id', $folders)->where('status', 'processing')->pluck('public_id')->all(), is_string(...)));
        foreach (array_diff($folders, $waiting) as $orphan) {
            $photos->forget($orphan);
        }

        if ($released > 0 || $stuck > 0) {
            Log::warning('[Platform] released credit holds of calls that never finished', ['holds' => $released, 'async_estimates' => $stuck]);
        }

        $this->info("Released {$released} holds and failed {$stuck} async estimates.");

        return self::SUCCESS;
    }
}
