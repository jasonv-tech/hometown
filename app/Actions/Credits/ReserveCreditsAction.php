<?php

declare(strict_types=1);

namespace App\Actions\Credits;

use App\Domain\Credits\MonthlyCapReached;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\BillingCustomer;
use App\Models\Platform\CreditHold;
use App\Models\Platform\CreditLot;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;

/**
 * Holds a call's credits under a lock on the customer's row, so two calls never spend the same credit. The hold
 * then settles into an entry or is given back; the soonest-expiring lot gives first, a lot that never expires last.
 */
final readonly class ReserveCreditsAction
{
    public function __construct(private CheckSpendingCapAction $caps) {}

    /**
     * The hold, or null when the balance is short. A hold with $until is given back after that moment instead of
     * after three minutes: an async call waits in a queue first.
     *
     * @throws MonthlyCapReached
     */
    public function execute(ApiTenant $tenant, int $credits, string $environment = 'live', ?DateTimeInterface $until = null): ?CreditHold
    {
        $customer = BillingCustomer::forTenant($tenant);

        return DB::transaction(function () use ($tenant, $customer, $credits, $environment, $until): ?CreditHold {
            $locked = BillingCustomer::query()->whereKey($customer->id)->lockForUpdate()->first() ?? $customer;
            // Inside the lock, so two calls racing for the last credits under the cap cannot both pass.
            $this->caps->execute($tenant, $locked, $credits, $environment);
            $lots = $customer->lots()->usable($environment)->lockForUpdate()->get();
            if ($lots->sum(static fn (CreditLot $lot): int => $lot->credits_remaining) < $credits) {
                return null;
            }

            $allocations = [];
            $left = $credits;
            foreach ($lots as $lot) {
                if ($left === 0) {
                    break;
                }

                $take = min($left, $lot->credits_remaining);
                CreditLot::query()->whereKey($lot->id)->decrement('credits_remaining', $take);
                $allocations[] = ['lot_id' => $lot->id, 'credits' => $take];
                $left -= $take;
            }

            return CreditHold::query()->create(['billing_customer_id' => $customer->id, 'api_tenant_id' => $tenant->id, 'environment' => $environment, 'credits' => $credits, 'lot_allocations' => $allocations, 'expires_at' => $until]);
        });
    }
}
