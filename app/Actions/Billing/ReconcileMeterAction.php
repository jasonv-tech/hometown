<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Actions\Ops\AlertOpsAction;
use App\Contracts\Billing\BillingGatewayContract;
use App\Mail\Ops\BillingReconciliationAlertMail;
use App\Models\Platform\BillingCustomer;
use App\Models\Platform\CreditLedgerEntry;
use App\Models\Platform\MeterBatch;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Log;

/**
 * Each night, what Stripe's meter counted for the day before against what the ledger charged, per
 * customer. A gap over the tolerance (0.5 %) reaches the team, with the charges not sent yet: Stripe
 * would bill a different amount from what the ledger charged.
 */
final readonly class ReconcileMeterAction
{
    public function __construct(private BillingGatewayContract $gateway, private AlertOpsAction $alert) {}

    /** @return list<array{customer: int, expected: int, metered: int, unsent: int}> the customers out of tolerance */
    public function execute(CarbonInterface $day): array
    {
        $from = Date::instance($day)->utc()->startOfDay();
        $to = $from->copy()->addDay();
        $tolerance = config()->float('platform.billing.reconcile_tolerance');
        $expected = $this->charged($from, $to);
        $unsent = $this->unsent($from, $to);
        $gaps = [];

        BillingCustomer::query()->whereIn('id', array_keys($expected))->whereNotNull('stripe_customer_id')->get()
            ->each(function (BillingCustomer $customer) use ($expected, $unsent, $from, $to, $tolerance, &$gaps): void {
                $want = $expected[$customer->id] ?? 0;
                $metered = $this->gateway->meteredCredits((string) $customer->stripe_customer_id, $from, $to);
                if (abs($metered - $want) > $tolerance * max($want, 1)) {
                    $gaps[] = ['customer' => $customer->id, 'expected' => $want, 'metered' => $metered, 'unsent' => $unsent[$customer->id] ?? 0];
                }
            });

        if ($gaps !== []) {
            $this->alert->execute('[billing] meter reconciliation found a difference', ['day' => $from->toDateString(), 'gaps' => $gaps], new BillingReconciliationAlertMail('meter', $from->toDateString(), $gaps));
        }

        Log::channel('billing')->info('Meter reconciled', ['day' => $from->toDateString(), 'customers' => count($expected), 'gaps' => count($gaps)]);

        return $gaps;
    }

    /** @return array<int, int> live credits the ledger charged in [from, to), by customer */
    private function charged(CarbonInterface $from, CarbonInterface $to): array
    {
        $charged = [];
        CreditLedgerEntry::query()->where('environment', 'live')->where('kind', 'consumption')
            ->where('occurred_at', '>=', $from)->where('occurred_at', '<', $to)
            ->get(['billing_customer_id', 'delta_credits'])
            ->each(static function (CreditLedgerEntry $entry) use (&$charged): void {
                $charged[$entry->billing_customer_id] = ($charged[$entry->billing_customer_id] ?? 0) - $entry->delta_credits;
            });

        return $charged;
    }

    /** @return array<int, int> charges of [from, to) Stripe has not had yet, in no batch or in one unsent, by customer */
    private function unsent(CarbonInterface $from, CarbonInterface $to): array
    {
        $customers = [
            ...CreditLedgerEntry::query()->where('environment', 'live')->where('kind', 'consumption')->whereNull('meter_batch_id')
                ->where('occurred_at', '>=', $from)->where('occurred_at', '<', $to)->get(['billing_customer_id'])
                ->map(static fn (CreditLedgerEntry $entry): int => $entry->billing_customer_id)->all(),
            ...MeterBatch::query()->where('window_start', '>=', $from)->where('window_start', '<', $to)->whereNull('sent_at')
                ->where(static fn (Builder $q): \Illuminate\Contracts\Database\Query\Builder => $q->whereNull('error')->orWhere('error', '!=', 'no_stripe_customer'))
                ->get(['billing_customer_id'])->map(static fn (MeterBatch $batch): int => $batch->billing_customer_id)->all(),
        ];

        return array_count_values($customers);
    }
}
