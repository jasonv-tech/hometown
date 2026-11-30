<?php

declare(strict_types=1);

namespace App\Actions\Credits;

use App\Actions\Ops\AlertOpsAction;
use App\Domain\Credits\PricingCatalog;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\Platform\ApiTenantStatus;
use App\Mail\Ops\OpsAlertMail;
use App\Models\Payment;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\ApiTenantEvent;
use App\Models\Platform\BillingCustomer;
use App\Models\Platform\CreditLot;
use App\Support\StripeValue;
use DateTimeInterface;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * The one place a paid invoice becomes credits (ADR-04: invoice.paid credits, the Checkout session
 * never does). Each line that buys credits makes one lot, once, with its own expiry; the invoice is
 * recorded as a payment, and a price the catalog does not know reaches the team.
 */
final readonly class GrantInvoiceCreditsAction
{
    public function __construct(
        private GrantCreditsAction $grant,
        private PricingCatalog $catalog,
        private AlertOpsAction $alert,
    ) {}

    /**
     * @param  array<mixed>  $invoice  an invoice object as Stripe sends it
     * @return list<CreditLot>
     */
    public function execute(array $invoice): array
    {
        $invoiceId = StripeValue::text($invoice['id'] ?? null);
        $customer = BillingCustomer::byStripeId(StripeValue::text($invoice['customer'] ?? null));
        $tenant = $customer?->tenant();
        if ($invoiceId === '' || ! $customer instanceof BillingCustomer || ! $tenant instanceof ApiTenant) {
            Log::channel('billing')->info('Paid invoice is not for an Estimate API customer', ['invoice' => $invoiceId]);

            return [];
        }

        $lines = $this->lines($invoice);
        $this->alertUnknownPrices($invoiceId, $lines);

        return DB::transaction(function () use ($tenant, $customer, $invoice, $invoiceId, $lines): array {
            BillingCustomer::query()->whereKey($customer->id)->lockForUpdate()->first();
            $lots = [];
            foreach ($lines as $index => $line) {
                $lot = $this->creditLine($tenant, $customer, $invoice, $invoiceId.':'.StripeValue::text($line['id'] ?? $index), $line);
                if ($lot instanceof CreditLot) {
                    $lots[] = $lot;
                }
            }

            $this->recordPayment($customer, $invoice, $invoiceId, $lines);
            $this->activate($tenant);
            if ($customer->auto_topup_invoice_id === $invoiceId) {
                $customer->forceFill(['auto_topup_invoice_id' => null, 'auto_topup_started_at' => null])->save();
            }

            return $lots;
        });
    }

    /**
     * The lot one line buys, made once; null for a line that buys no credits.
     *
     * @param  array<mixed>  $invoice
     * @param  array<mixed>  $line
     */
    private function creditLine(ApiTenant $tenant, BillingCustomer $customer, array $invoice, string $ref, array $line): ?CreditLot
    {
        [$credits, $expiresAt] = $this->lineCredits($line);
        if ($credits === 0) {
            return null;
        }

        return CreditLot::query()->where('billing_customer_id', $customer->id)->where('source', 'stripe')->where('source_ref', $ref)->first()
            ?? $this->grant->execute($tenant, $credits, $expiresAt, 'stripe', $ref, 'Paid invoice '.StripeValue::text($invoice['number'] ?? $invoice['id'] ?? ''), kind: 'paid');
    }

    /**
     * One line's credits and their expiry: a pack lasts its months, a plan's credits its period.
     *
     * @param  array<mixed>  $line
     * @return array{0: int, 1: DateTimeInterface|null}
     */
    private function lineCredits(array $line): array
    {
        $product = $this->catalog->productForPrice($this->priceOf($line));
        if ($product === null) {
            return [0, null];
        }

        if ($this->catalog->isPack($product)) {
            $quantity = max(1, StripeValue::int($line['quantity'] ?? 1));

            return [$this->catalog->packCredits($product) * $quantity, Date::now()->addMonthsNoOverflow($this->catalog->packExpiresMonths($product))];
        }

        $end = is_array($line['period'] ?? null) ? StripeValue::int($line['period']['end'] ?? 0) : 0;

        return [$this->catalog->includedCredits($product), $end > 0 ? Date::createFromTimestamp($end) : null];
    }

    /** @param list<array<mixed>> $lines */
    private function alertUnknownPrices(string $invoiceId, array $lines): void
    {
        $unknown = [];
        foreach ($lines as $line) {
            $price = $this->priceOf($line);
            if (StripeValue::int($line['amount'] ?? 0) > 0 && ! $this->catalog->knowsPrice($price)) {
                $unknown[] = $price === '' ? 'no price' : $price;
            }
        }

        if ($unknown !== []) {
            $this->alert->execute('[billing] a paid invoice has a price the catalog does not know', ['invoice' => $invoiceId, 'prices' => $unknown], new OpsAlertMail(
                'A paid invoice bought something the catalog does not sell',
                ["Invoice {$invoiceId} was paid for ".implode(', ', $unknown).', and no credits came of it.', 'Check the STRIPE_PRICE_* settings against the prices in Stripe, then credit the customer from the panel.'],
            ));
        }
    }

    /**
     * @param  array<mixed>  $invoice
     * @param  list<array<mixed>>  $lines
     */
    private function recordPayment(BillingCustomer $customer, array $invoice, string $invoiceId, array $lines): void
    {
        $amount = StripeValue::int($invoice['amount_paid'] ?? 0);
        // billing_customer_id is not fillable on Payment, the contractors' model; the row is filled by hand.
        $payment = Payment::query()->firstOrNew(['provider' => 'stripe', 'provider_payment_id' => $invoiceId]);
        if ($amount === 0 || $payment->exists) {
            return;
        }

        $payment->forceFill([
            'billing_customer_id' => $customer->id,
            'provider_customer_id' => StripeValue::text($invoice['customer'] ?? null),
            'amount_cents' => $amount,
            'currency' => strtoupper(StripeValue::text($invoice['currency'] ?? $customer->currency)),
            'status' => PaymentStatus::Succeeded->value,
            'payment_type' => $this->buysAPlan($lines) ? PaymentType::ApiSubscription->value : PaymentType::CreditTopup->value,
            'processed_at' => now(),
        ])->save();
    }

    /** @param list<array<mixed>> $lines */
    private function buysAPlan(array $lines): bool
    {
        foreach ($lines as $line) {
            $product = $this->catalog->productForPrice($this->priceOf($line));
            if ($product !== null && $this->catalog->isPlan($product)) {
                return true;
            }
        }

        return false;
    }

    /** A purchase opens an account that was waiting for one; a past-due one is cleared by ClearPastDueAction. */
    private function activate(ApiTenant $tenant): void
    {
        if ($tenant->status !== ApiTenantStatus::Pending) {
            return;
        }

        $tenant->forceFill(['status' => ApiTenantStatus::Active])->save();
        ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => 'activated', 'details' => ['via' => 'stripe']]);
    }

    /**
     * @param  array<mixed>  $invoice
     * @return list<array<mixed>>
     */
    private function lines(array $invoice): array
    {
        $lines = is_array($invoice['lines'] ?? null) && is_array($invoice['lines']['data'] ?? null) ? $invoice['lines']['data'] : [];

        return array_values(array_filter($lines, is_array(...)));
    }

    /** @param array<mixed> $line */
    private function priceOf(array $line): string
    {
        $pricing = is_array($line['pricing'] ?? null) ? $line['pricing'] : [];
        $details = is_array($pricing['price_details'] ?? null) ? $pricing['price_details'] : [];
        $price = $details['price'] ?? (is_array($line['price'] ?? null) ? ($line['price']['id'] ?? null) : ($line['price'] ?? null));

        return StripeValue::text($price);
    }
}
