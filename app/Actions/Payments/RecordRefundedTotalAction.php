<?php

declare(strict_types=1);

namespace App\Actions\Payments;

use App\Actions\Crm\RecordActivityAction;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\Payment;
use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Stripe\Stripe;

/** Brings the refund rows up to the total Stripe reports. A refund made in */
final readonly class RecordRefundedTotalAction
{
    public function __construct(
        private RecordActivityAction $recordActivityAction,
    ) {
        Stripe::setApiKey(Typed::string(config('stripe.platform_secret')));
    }

    /**
     * Brings the refund rows up to the total Stripe reports. A refund made in Stripe's own dashboard reaches the app only as
     * that total, and without its row the payment counted in full. Stripe retries webhooks, so a total already recorded
     * writes nothing.
     */
    public function execute(Payment $payment, int $refundedCents): ?Payment
    {
        return DB::transaction(function () use ($payment, $refundedCents): ?Payment {
            Payment::whereKey($payment->id)->lockForUpdate()->first();
            $missing = $refundedCents - $this->refundedCentsFor($payment);
            if ($missing <= 0) {
                return null;
            }

            $row = Payment::create([
                'company_id' => $payment->company_id,
                'customer_id' => $payment->customer_id,
                'invoice_id' => $payment->invoice_id,
                'quote_id' => $payment->quote_id,
                'provider' => 'stripe',
                'amount_cents' => -$missing,
                'currency' => $payment->currency,
                'status' => PaymentStatus::Succeeded->value,
                'payment_type' => PaymentType::Refund->value,
                'processed_at' => now(),
                'payload' => ['refunded_payment_id' => $payment->id, 'recorded_from' => 'stripe_total'],
            ]);

            $this->recordActivityAction->execute(
                kind: 'payment.refunded',
                subject: $payment,
                companyId: $payment->company_id,
                actorType: 'system',
                summary: "Refund of \${$this->formatCents($missing)} processed",
            );

            return $row;
        });
    }

    /**
     * Total already refunded against a captured payment, as a positive cents value. Refunds are stored as sibling rows
     * with a negative amount; new ones carry payload->refunded_payment_id for a precise link, and any
     * legacy invoice-grouped refunds that predate that link.
     */
    private function refundedCentsFor(Payment $payment): int
    {
        $sum = Payment::query()
            ->where('company_id', $payment->company_id)
            ->where('payment_type', PaymentType::Refund->value)
            ->where(function (Builder $q) use ($payment): void {
                $q->getQuery()->where('payload->refunded_payment_id', $payment->id);
                if ($payment->invoice_id !== null) {
                    $q->orWhere(function (Builder $legacy) use ($payment): void {
                        $legacy->whereNull('payload->refunded_payment_id')
                            ->where('invoice_id', $payment->invoice_id);
                    });
                }
            })
            ->sum('amount_cents');

        // SUM() is text on MariaDB, and this file is strict.
        return abs((int) $sum);
    }

    private function formatCents(int $cents): string
    {
        return number_format(abs($cents) / 100, 2);
    }
}
