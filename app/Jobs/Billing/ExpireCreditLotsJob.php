<?php

declare(strict_types=1);

namespace App\Jobs\Billing;

use App\Actions\Credits\ExpireCreditLotsAction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/** Lots past their expiry, emptied into the ledger; app-store lots are never touched. */
final class ExpireCreditLotsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 1;

    public function __construct()
    {
        $this->onQueue('billing');
    }

    public function handle(ExpireCreditLotsAction $expire): void
    {
        $expire->execute();
    }
}
