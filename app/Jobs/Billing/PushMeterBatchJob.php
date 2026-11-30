<?php

declare(strict_types=1);

namespace App\Jobs\Billing;

use App\Actions\Billing\SendMeterUsageAction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/** Every five minutes: batch the windows that closed and send what Stripe's meter has not had yet. */
final class PushMeterBatchJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 1;

    public int $uniqueFor = 600;

    public function __construct()
    {
        $this->onQueue('billing');
    }

    public function handle(SendMeterUsageAction $send): void
    {
        $send->execute();
    }
}
