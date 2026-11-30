<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Actions\Ops\AlertOpsAction;
use App\Mail\Ops\BillingReconciliationAlertMail;
use App\Models\Platform\CreditHold;
use App\Models\Platform\CreditLedgerEntry;
use App\Models\Platform\CreditLot;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * The ledger against itself, per customer and environment: what left the lots must equal what the
 * ledger charged or expired plus what open holds keep. No difference is tolerated, and a hold open
 * past three minutes without an expiry of its own means a call that never settled.
 */
final readonly class ReconcileLedgerAction
{
    private const int STALE_HOLD_SECONDS = 180;

    public function __construct(private AlertOpsAction $alert) {}

    /** @return list<array{customer: int, environment: string, lots: int, ledger: int, holds: int}> */
    public function execute(): array
    {
        $out = $this->sums(CreditLot::query()->selectRaw('billing_customer_id, environment, SUM(credits_total - credits_remaining) AS n')->groupBy('billing_customer_id', 'environment'));
        $charged = $this->sums(CreditLedgerEntry::query()->selectRaw('billing_customer_id, environment, -SUM(delta_credits) AS n')->whereIn('kind', ['consumption', 'expiry'])->groupBy('billing_customer_id', 'environment'));
        $held = $this->sums(CreditHold::query()->selectRaw('billing_customer_id, environment, SUM(credits) AS n')->open()->groupBy('billing_customer_id', 'environment'));

        $gaps = [];
        foreach (array_unique([...array_keys($out), ...array_keys($charged), ...array_keys($held)]) as $customer) {
            foreach (array_unique([...array_keys($out[$customer] ?? []), ...array_keys($charged[$customer] ?? []), ...array_keys($held[$customer] ?? [])]) as $environment) {
                $environment = (string) $environment;
                $lots = $out[$customer][$environment] ?? 0;
                $ledger = $charged[$customer][$environment] ?? 0;
                $holds = $held[$customer][$environment] ?? 0;
                if ($lots !== $ledger + $holds) {
                    $gaps[] = ['customer' => $customer, 'environment' => $environment, 'lots' => $lots, 'ledger' => $ledger, 'holds' => $holds];
                }
            }
        }

        $stale = CreditHold::query()->open()->whereNull('expires_at')
            ->where('created_at', '<', now()->subSeconds(self::STALE_HOLD_SECONDS))->count();

        if ($gaps !== [] || $stale > 0) {
            $this->alert->execute('[billing] ledger reconciliation found a difference', ['gaps' => $gaps, 'stale_holds' => $stale], new BillingReconciliationAlertMail('ledger', now()->toDateString(), $gaps, $stale));
        }

        Log::channel('billing')->info('Ledger reconciled', ['gaps' => count($gaps), 'stale_holds' => $stale]);

        return $gaps;
    }

    /**
     * @param  Builder<covariant Model>  $query  rows of billing_customer_id, environment and n
     * @return array<int, array<string, int>> by customer, then environment
     */
    private function sums(Builder $query): array
    {
        $sums = [];
        foreach ($query->toBase()->get() as $row) {
            $customer = data_get($row, 'billing_customer_id');
            $environment = data_get($row, 'environment');
            $n = data_get($row, 'n');
            if (is_numeric($customer) && is_string($environment)) {
                // MariaDB hands SUM() back as a string.
                $sums[(int) $customer][$environment] = is_numeric($n) ? (int) $n : 0;
            }
        }

        return $sums;
    }
}
