<?php

declare(strict_types=1);

namespace App\Console\Commands\Ops;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Deletes webhook events older than --days from the two idempotency logs. Stripe stops retrying after three days and
 * RevenueCat sooner, so 90 days is a long margin: an id that old will not be delivered again. php artisan
 * stripe:events:prune --days=90 php artisan revenuecat:events:prune --days=90
 */
abstract class PruneWebhookEvents extends Command
{
    private const int MINIMUM_DAYS = 30;

    public function handle(): int
    {
        $days = (int) $this->option('days');
        if ($days < self::MINIMUM_DAYS) {
            $this->error(sprintf('Refusing to keep fewer than %d days: a retried event could be applied twice.', self::MINIMUM_DAYS));

            return self::FAILURE;
        }

        $cutoff = CarbonImmutable::now()->subDays($days);
        $deleted = DB::table($this->eventTable())->where('received_at', '<', $cutoff)->delete();

        $this->info(sprintf('Deleted %d event(s) received before %s from %s.', $deleted, $cutoff->toDateString(), $this->eventTable()));

        return self::SUCCESS;
    }

    abstract protected function eventTable(): string;
}
