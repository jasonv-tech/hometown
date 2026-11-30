<?php

declare(strict_types=1);

namespace App\Actions\Payments;

use App\Actions\Invoices\MarkInvoicePaidAction;
use App\Enums\PaymentStatus;
use App\Exceptions\Domain\DomainException;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Quote;
use App\Support\Typed;
use Illuminate\Support\Facades\DB;

/**
 * Money taken by hand: cash, a check, a transfer. Against an invoice it is recorded under the invoice's lock and never
 * past what is still owed, so a double click or a mistyped amount cannot count more than the invoice. The payment that
 * covers the rest marks the invoice paid. The pro's portal and the panel both record through here.
 */
final readonly class RecordManualPaymentAction
{
    public function __construct(
        private MarkInvoicePaidAction $markPaid,
    ) {}

    /** @param  array<string, mixed>  $fields */
    public function execute(array $fields): Payment
    {
        $amount = Typed::int($fields['amount_cents'] ?? null);

        return DB::transaction(function () use ($fields, $amount): Payment {
            $this->onlyTheirOwn($fields);
            [$invoice, $owed] = $this->payableInvoice($fields, $amount);

            $payment = new Payment;
            $payment->fill([
                ...$fields,
                'customer_id' => $fields['customer_id'] ?? $invoice?->customer_id,
                'amount_cents' => $amount,
                'currency' => 'USD',
                'status' => PaymentStatus::Succeeded->value,
                'processed_at' => now(),
            ])->save();

            // Paid in full: the invoice is paid, with this payment as its money.
            if ($invoice !== null && $amount === $owed) {
                $this->markPaid->execute($invoice, Typed::string($fields['provider'] ?? null));
            }

            return $payment;
        });
    }

    /**
     * What the payment is for is the business's own: a customer, quote or job of another one is not.
     *
     * @param  array<string, mixed>  $fields
     */
    private function onlyTheirOwn(array $fields): void
    {
        foreach (['customer' => Customer::class, 'quote' => Quote::class, 'appointment' => Appointment::class] as $what => $model) {
            $id = $fields[$what.'_id'] ?? null;
            if (Typed::given($id) && ! $model::whereKey($id)->where('company_id', $fields['company_id'] ?? null)->exists()) {
                throw new DomainException("That {$what} belongs to another business.");
            }
        }
    }

    /**
     * The invoice paid, locked, and what is still owed on it; never one of another business, one already settled,
     * or more than it owes.
     *
     * @param  array<string, mixed>  $fields
     * @return array{?Invoice, ?int}
     */
    private function payableInvoice(array $fields, int $amount): array
    {
        $invoiceId = Typed::id($fields['invoice_id'] ?? null);
        if ($invoiceId === null) {
            return [null, null];
        }

        $invoice = Invoice::whereKey($invoiceId)->lockForUpdate()->first();
        if ($invoice === null || $invoice->company_id !== Typed::int($fields['company_id'] ?? null)) {
            throw new DomainException('That invoice belongs to another business.');
        }

        if (! $invoice->isPayable()) {
            throw new DomainException('That invoice is already paid or void.');
        }

        $owed = (int) round(Typed::float($invoice->total) * 100) - Typed::int(Payment::where('invoice_id', $invoice->id)->countsAsMoney()->sum('amount_cents'));
        if ($amount > $owed) {
            throw new DomainException('That is more than the $'.number_format($owed / 100, 2).' still owed on this invoice.');
        }

        return [$invoice, $owed];
    }
}
