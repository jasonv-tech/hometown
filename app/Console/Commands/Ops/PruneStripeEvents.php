<?php

declare(strict_types=1);

namespace App\Console\Commands\Ops;

use Override;

final class PruneStripeEvents extends PruneWebhookEvents
{
    protected $signature = 'stripe:events:prune {--days=90 : Keep this many days of events}';

    protected $description = 'Delete Stripe webhook events older than --days from stripe_events';

    #[Override]
    protected function eventTable(): string
    {
        return 'stripe_events';
    }
}
