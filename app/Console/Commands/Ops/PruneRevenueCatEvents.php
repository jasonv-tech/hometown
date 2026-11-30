<?php

declare(strict_types=1);

namespace App\Console\Commands\Ops;

use Override;

final class PruneRevenueCatEvents extends PruneWebhookEvents
{
    protected $signature = 'revenuecat:events:prune {--days=90 : Keep this many days of events}';

    protected $description = 'Delete RevenueCat webhook events older than --days from revenuecat_events';

    #[Override]
    protected function eventTable(): string
    {
        return 'revenuecat_events';
    }
}
