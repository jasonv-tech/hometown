<?php

declare(strict_types=1);

namespace App\Console\Commands\Billing;

use App\Jobs\Billing\ProcessStripeBillingEventJob;
use App\Models\StripeEvent;
use Illuminate\Console\Command;

/**
 * billing:retry-events: queues again every Billing event left unprocessed for ten minutes, a dispatch
 * lost or a worker that died, until it fails ProcessStripeBillingEventJob::GIVE_UP_AFTER times.
 */
final class RetryStripeEvents extends Command
{
    private const int WAIT_MINUTES = 10;

    protected $signature = 'billing:retry-events {--event= : One event id, queued again whatever its attempts}';

    protected $description = 'Queue again the Stripe Billing events that are still unprocessed';

    public function handle(): int
    {
        $one = $this->option('event');
        if (is_string($one) && $one !== '') {
            $found = StripeEvent::of('billing', $one)->whereNull('processed_at')->update(['attempts' => 0]);
            if ($found === 0) {
                $this->error("No unprocessed Billing event {$one}.");

                return self::FAILURE;
            }

            dispatch(new ProcessStripeBillingEventJob($one));
            $this->info("Queued {$one}.");

            return self::SUCCESS;
        }

        $queued = 0;
        StripeEvent::query()->where('source', 'billing')->whereNull('processed_at')
            ->where('received_at', '<', now()->subMinutes(self::WAIT_MINUTES))
            ->where('attempts', '<', ProcessStripeBillingEventJob::GIVE_UP_AFTER)
            ->oldest('received_at')->limit(500)->get(['id'])
            ->each(static function (StripeEvent $event) use (&$queued): void {
                dispatch(new ProcessStripeBillingEventJob($event->id));
                $queued++;
            });
        $this->info("Queued {$queued} unprocessed events.");

        return self::SUCCESS;
    }
}
