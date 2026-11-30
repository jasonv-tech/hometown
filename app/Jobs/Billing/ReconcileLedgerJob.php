<?php

declare(strict_types=1);

namespace App\Jobs\Billing;

use App\Actions\Billing\ReconcileLedgerAction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/** The credit ledger against its lots and open holds. */
final class ReconcileLedgerJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 1;

    public function __construct()
    {
        $this->onQueue('billing');
    }

    public function handle(ReconcileLedgerAction $reconcile): void
    {
        $reconcile->execute();
    }
}
