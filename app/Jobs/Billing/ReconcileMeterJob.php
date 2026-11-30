<?php

declare(strict_types=1);

namespace App\Jobs\Billing;

use App\Actions\Billing\ReconcileMeterAction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Date;

/** Yesterday's meter in Stripe against the batches sent for it. */
final class ReconcileMeterJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [300, 900];

    public function __construct(public readonly ?string $day = null)
    {
        $this->onQueue('billing');
    }

    public function handle(ReconcileMeterAction $reconcile): void
    {
        $reconcile->execute($this->day === null ? Date::yesterday('UTC') : Date::parse($this->day, 'UTC'));
    }
}
