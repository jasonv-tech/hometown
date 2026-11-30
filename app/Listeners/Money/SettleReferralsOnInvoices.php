<?php

declare(strict_types=1);

namespace App\Listeners\Money;

use App\Actions\Money\OpenReferralSettlementAction;
use App\Events\Invoices\InvoicePaid;
use App\Events\Invoices\InvoiceRefunded;
use App\Models\Money\ReferralSettlement;

/**
 * A paid invoice opens the referral's settlement. A refund before it is settled voids it when nothing was kept, and
 * otherwise takes the commission on what the customer still paid.
 */
final readonly class SettleReferralsOnInvoices
{
    public function __construct(private OpenReferralSettlementAction $open) {}

    public function paid(InvoicePaid $event): void
    {
        $this->open->execute($event->invoiceType, $event->invoiceId, $event->totalCents, $event->currency);
    }

    public function refunded(InvoiceRefunded $event): void
    {
        $settlement = ReferralSettlement::query()->where('invoice_type', $event->invoiceType)->where('invoice_id', $event->invoiceId)->whereIn('status', ['pending', 'due'])->first();
        if (! $settlement instanceof ReferralSettlement) {
            return;
        }

        if ($event->keptCents <= 0) {
            $settlement->forceFill(['status' => 'void', 'voided_at' => now()])->save();
            $settlement->referral?->forceFill(['settlement_status' => 'void'])->save();

            return;
        }

        $bps = (int) $settlement->referral?->commission_bps;
        $settlement->forceFill(['amount_cents' => min($settlement->amount_cents, ReferralSettlement::amountFor($event->keptCents, $bps))])->save();
    }
}
