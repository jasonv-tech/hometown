<?php

declare(strict_types=1);

namespace App\Actions\Credits;

use App\Domain\Credits\MonthlyCapReached;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\BillingCustomer;
use App\Models\Platform\CreditHold;
use App\Models\Platform\CreditLedgerEntry;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Date;

/**
 * The tenant's and its paying customer's monthly caps, checked under the customer's lock against what the
 * ledger charged this month plus open holds, both written under that lock: two calls racing for the last
 * credits cannot both pass. The month is the tenant's; a null cap is no cap.
 */
final readonly class CheckSpendingCapAction
{
    /** @throws MonthlyCapReached */
    public function execute(ApiTenant $tenant, BillingCustomer $customer, int $credits, string $environment): void
    {
        if ($environment !== 'live' || ($tenant->monthly_credit_cap === null && $customer->monthly_cap_credits === null)) {
            return;
        }

        $zone = is_string($tenant->timezone) && $tenant->timezone !== '' ? $tenant->timezone : 'UTC';
        $start = Date::now($zone)->startOfMonth();
        $resetsAt = $start->copy()->addMonthNoOverflow();

        if ($tenant->monthly_credit_cap !== null) {
            $spent = $this->spent('api_tenant_id', $tenant->id, $start);
            $this->within($tenant->monthly_credit_cap, $spent, $credits, $resetsAt, 'account');
        }

        if ($customer->monthly_cap_credits !== null) {
            $spent = $this->spent('billing_customer_id', $customer->id, $start);
            $this->within($customer->monthly_cap_credits, $spent, $credits, $resetsAt, 'billing');
        }
    }

    /** @throws MonthlyCapReached */
    private function within(int $cap, int $spent, int $credits, CarbonInterface $resetsAt, string $whose): void
    {
        if ($spent + $credits > $cap) {
            throw new MonthlyCapReached($cap, $spent, $resetsAt, $whose);
        }
    }

    /** Live credits charged since the month started plus those held by calls still running, for one tenant or customer. */
    private function spent(string $column, int $id, CarbonInterface $start): int
    {
        $charged = CreditLedgerEntry::query()->where($column, $id)->where('environment', 'live')->where('kind', 'consumption')
            ->where('occurred_at', '>=', $start->copy()->utc())->sum('delta_credits');
        $held = CreditHold::query()->where($column, $id)->where('environment', 'live')
            ->open()->sum('credits');

        return (is_numeric($held) ? (int) $held : 0) - (is_numeric($charged) ? (int) $charged : 0);
    }
}
