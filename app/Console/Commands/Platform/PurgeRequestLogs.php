<?php

declare(strict_types=1);

namespace App\Console\Commands\Platform;

use App\Models\Platform\ApiRequest;
use App\Models\Platform\ApiRequestLog;
use Illuminate\Console\Command;

/**
 * The bodies of a request are erased when the retention its tenant chose runs out, and the request's own
 * row (route, status, credits, latency, hashed IP) after platform.retention.request_metadata_months, as
 * the API Terms say. Its ledger entries stay and lose only the link.
 */
final class PurgeRequestLogs extends Command
{
    protected $signature = 'platform:purge-request-logs';

    protected $description = "Erase stored request bodies past their tenant's retention, and request metadata past its months";

    public function handle(): int
    {
        $gone = 0;
        do {
            $deleted = ApiRequestLog::query()->withoutGlobalScopes()->where('expires_at', '<', now())->limit(1000)->delete();
            $gone += is_int($deleted) ? $deleted : 0;
        } while ($deleted === 1000);

        $old = 0;
        $cutoff = now()->subMonthsNoOverflow(config()->integer('platform.retention.request_metadata_months'));
        do {
            $deleted = ApiRequest::query()->withoutGlobalScopes()->where('occurred_at', '<', $cutoff)->limit(1000)->delete();
            $old += is_int($deleted) ? $deleted : 0;
        } while ($deleted === 1000);

        $this->info("Erased the bodies of {$gone} requests and {$old} requests past their months.");

        return self::SUCCESS;
    }
}
