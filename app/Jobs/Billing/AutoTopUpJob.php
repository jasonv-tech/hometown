<?php

declare(strict_types=1);

namespace App\Jobs\Billing;

use App\Actions\Billing\ChargeAutoTopUpAction;
use App\Models\Platform\BillingCustomer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/** A live call settled and the customer has an automatic top-up: buy its pack if the balance is now under the threshold. */
final class AutoTopUpJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 1;

    public function __construct(public readonly int $billingCustomerId)
    {
        $this->onQueue('billing');
    }

    public function handle(ChargeAutoTopUpAction $topUp): void
    {
        $customer = BillingCustomer::query()->find($this->billingCustomerId);
        if ($customer !== null) {
            $topUp->execute($customer);
        }
    }
}
