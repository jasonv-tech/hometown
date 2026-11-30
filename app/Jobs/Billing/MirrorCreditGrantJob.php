<?php

declare(strict_types=1);

namespace App\Jobs\Billing;

use App\Actions\Credits\MirrorCreditGrantAction;
use App\Models\Platform\CreditLot;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * A lot just committed, sent to Stripe as a Credit Grant; billing:mirror-grants retries one that failed.
 * Two runs for one lot are harmless: the lot id is the idempotency key, so Stripe answers the same grant.
 */
final class MirrorCreditGrantJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public function __construct(public readonly int $lotId)
    {
        $this->onQueue('billing');
    }

    public function handle(MirrorCreditGrantAction $mirror): void
    {
        $lot = CreditLot::query()->find($this->lotId);
        if ($lot !== null) {
            $mirror->execute($lot);
        }
    }
}
