<?php

declare(strict_types=1);

namespace App\Jobs\Platform;

use App\Models\Platform\ApiEvent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/** Deletes events older than platform.webhooks.events_retention_days, with their deliveries. */
final class PruneApiEventsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 1;

    public function __construct()
    {
        $this->onQueue('webhooks');
    }

    public function handle(): void
    {
        $cutoff = now()->subDays((int) config('platform.webhooks.events_retention_days'));
        do {
            $deleted = ApiEvent::query()->withoutGlobalScopes()->where('occurred_at', '<', $cutoff)->limit(1000)->delete();
        } while ($deleted === 1000);
    }
}
