<?php

declare(strict_types=1);

namespace App\Services\Billing;

use App\Contracts\Billing\BillingGatewayContract;
use App\Data\Billing\BillingAccount;
use App\Domain\Billing\TaxIdKind;
use App\Domain\Billing\TaxIdRejected;
use App\Domain\Billing\TopUpDeclined;
use App\Domain\Credits\PricingCatalog;
use DateTimeInterface;
use Override;
use RuntimeException;
use Stripe\Exception\CardException;
use Stripe\Exception\InvalidRequestException;
use Stripe\StripeClient;

/** The Estimate API's billing on Stripe (stripe-php 21): customers, Checkout, the meter and Credit Grants. */
final class StripeBillingGateway implements BillingGatewayContract
{
    private ?StripeClient $client = null;

    public function __construct(private readonly PricingCatalog $catalog) {}

    #[Override]
    public function createCustomer(BillingAccount $account): string
    {
        return $this->stripe()->customers->create([
            'email' => $account->email,
            'metadata' => ['billing_customer_id' => (string) $account->id, 'currency' => strtolower($account->currency)],
        ], ['idempotency_key' => 'billing-customer-'.$account->id])->id;
    }

    #[Override]
    public function syncTaxProfile(string $customerId, BillingAccount $account): void
    {
        $address = $account->address ?? [];
        $params = ['tax_exempt' => $account->taxExempt ? 'exempt' : 'none'];
        if ($account->legalName !== null) {
            $params['name'] = $account->legalName;
        }

        if ($address !== []) {
            $params['address'] = array_filter([
                'line1' => $address['line1'] ?? null,
                'line2' => $address['line2'] ?? null,
                'city' => $address['city'] ?? null,
                'state' => $address['region'] ?? null,
                'postal_code' => $address['postal_code'] ?? null,
                'country' => $address['country'] ?? $account->country,
            ], static fn (?string $value): bool => $value !== null && $value !== '');
        }

        $this->stripe()->customers->update($customerId, $params);
    }

    #[Override]
    public function checkout(string $customerId, string $product, string $currency, string $successUrl, string $cancelUrl, array $metadata): array
    {
        $metadata += ['product' => $product];
        $base = [
            'customer' => $customerId,
            'currency' => strtolower($currency),
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'metadata' => $metadata,
            'automatic_tax' => ['enabled' => (bool) config('stripe.billing.tax_enabled')],
            'customer_update' => ['address' => 'auto', 'name' => 'auto'],
        ];

        $session = $this->catalog->isPack($product)
            ? $this->stripe()->checkout->sessions->create($base + [
                'mode' => 'payment',
                'line_items' => [['price' => $this->catalog->packPrice($product), 'quantity' => 1]],
                // An invoice for the purchase: invoice.paid is the only event that credits (ADR-04).
                'invoice_creation' => ['enabled' => true, 'invoice_data' => ['metadata' => $metadata]],
                // The card stays on file for the automatic top-up.
                'payment_intent_data' => ['setup_future_usage' => 'off_session', 'metadata' => $metadata],
            ])
            : $this->stripe()->checkout->sessions->create($base + [
                'mode' => 'subscription',
                'line_items' => [
                    ['price' => $this->catalog->planPrice($product), 'quantity' => 1],
                    ['price' => $this->catalog->planMeteredPrice($product)],
                ],
                'subscription_data' => ['metadata' => $metadata],
                // A plan's page closes after 30 minutes, the shortest Stripe allows, so only one is open at a time.
                'expires_at' => now()->addMinutes(30)->getTimestamp(),
            ]);

        return [
            'id' => $session->id, 'url' => (string) $session->url, 'expires_at' => (int) $session->expires_at,
            'amount_total' => (int) $session->amount_total, 'currency' => strtoupper((string) $session->currency),
        ];
    }

    #[Override]
    public function pluginCheckout(string $customerId, string $priceId, int $userId, string $successUrl, string $cancelUrl): array
    {
        $session = $this->stripe()->checkout->sessions->create([
            'customer' => $customerId,
            'mode' => 'subscription',
            'client_reference_id' => (string) $userId,
            'line_items' => [['price' => $priceId, 'quantity' => 1]],
            'subscription_data' => ['metadata' => ['user_id' => (string) $userId]],
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'automatic_tax' => ['enabled' => (bool) config('stripe.billing.tax_enabled')],
            'customer_update' => ['address' => 'auto', 'name' => 'auto'],
        ]);

        return ['id' => $session->id, 'url' => (string) $session->url];
    }

    #[Override]
    public function pluginPurchase(string $customerId, string $priceId, int $userId, string $feature, string $successUrl, string $cancelUrl): array
    {
        $metadata = ['user_id' => (string) $userId, 'feature' => $feature];
        $session = $this->stripe()->checkout->sessions->create([
            'customer' => $customerId,
            'mode' => 'payment',
            'client_reference_id' => (string) $userId,
            'line_items' => [['price' => $priceId, 'quantity' => 1]],
            'metadata' => $metadata,
            'payment_intent_data' => ['metadata' => $metadata],
            'invoice_creation' => ['enabled' => true, 'invoice_data' => ['metadata' => $metadata]],
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'automatic_tax' => ['enabled' => (bool) config('stripe.billing.tax_enabled')],
            'customer_update' => ['address' => 'auto', 'name' => 'auto'],
        ]);

        return ['id' => $session->id, 'url' => (string) $session->url];
    }

    #[Override]
    public function setupCard(string $customerId, string $currency, string $successUrl, string $cancelUrl): array
    {
        $session = $this->stripe()->checkout->sessions->create([
            'mode' => 'setup',
            'customer' => $customerId,
            'currency' => strtolower($currency),
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'metadata' => ['product' => 'card'],
        ]);

        return ['id' => $session->id, 'url' => (string) $session->url];
    }

    #[Override]
    public function keepCardFrom(string $customerId, string $checkoutSessionId): bool
    {
        $session = $this->stripe()->checkout->sessions->retrieve($checkoutSessionId, ['expand' => ['setup_intent', 'payment_intent', 'subscription']]);
        $method = $session->setup_intent->payment_method ?? $session->payment_intent->payment_method ?? $session->subscription->default_payment_method ?? null;
        $method = is_object($method) ? ($method->id ?? null) : $method;
        if (! is_string($method) || $method === '') {
            return false;
        }

        $this->stripe()->customers->update($customerId, ['invoice_settings' => ['default_payment_method' => $method]]);

        return true;
    }

    #[Override]
    public function portalUrl(string $customerId, string $returnUrl): string
    {
        $params = ['customer' => $customerId, 'return_url' => $returnUrl];
        $configuration = config('stripe.billing.portal_configuration');
        if (is_string($configuration) && $configuration !== '') {
            $params['configuration'] = $configuration;
        }

        return (string) $this->stripe()->billingPortal->sessions->create($params)->url;
    }

    #[Override]
    public function addTaxId(string $customerId, string $country, string $value): string
    {
        $kind = TaxIdKind::for($country, $value);
        try {
            return $this->stripe()->customers->createTaxId($customerId, ['type' => $kind->type, 'value' => $kind->value])->id;
        } catch (InvalidRequestException $invalidRequestException) {
            throw new TaxIdRejected($invalidRequestException->getMessage(), 0, $invalidRequestException);
        }
    }

    #[Override]
    public function removeTaxId(string $customerId, string $taxIdId): void
    {
        $this->stripe()->customers->deleteTaxId($customerId, $taxIdId);
    }

    #[Override]
    public function chargeTopUp(string $customerId, string $pack, array $metadata, string $idempotencyKey): string
    {
        $metadata += ['product' => $pack, 'top_up' => '1'];
        $invoice = $this->stripe()->invoices->create([
            'customer' => $customerId,
            'collection_method' => 'charge_automatically',
            'auto_advance' => false,
            'automatic_tax' => ['enabled' => (bool) config('stripe.billing.tax_enabled')],
            'metadata' => $metadata,
        ], ['idempotency_key' => $idempotencyKey.'-invoice']);
        $this->stripe()->invoiceItems->create([
            'customer' => $customerId,
            'invoice' => $invoice->id,
            'pricing' => ['price' => $this->catalog->packPrice($pack)],
            'quantity' => 1,
        ], ['idempotency_key' => $idempotencyKey.'-item']);
        $this->stripe()->invoices->finalizeInvoice($invoice->id);

        try {
            $this->stripe()->invoices->pay($invoice->id, ['off_session' => true]);
        } catch (CardException $cardException) {
            $this->stripe()->invoices->voidInvoice($invoice->id);

            throw new TopUpDeclined($invoice->id, $cardException->getMessage());
        }

        return $invoice->id;
    }

    #[Override]
    public function sendMeterEvent(string $customerId, int $credits, string $identifier, DateTimeInterface $at): void
    {
        $this->stripe()->billing->meterEvents->create([
            'event_name' => (string) config('stripe.billing.meter_event_name'),
            'payload' => ['stripe_customer_id' => $customerId, 'value' => (string) $credits],
            'identifier' => $identifier,
            'timestamp' => $at->getTimestamp(),
        ]);
    }

    #[Override]
    public function sendRecordsStored(string $customerId, int $count, string $identifier, DateTimeInterface $at): void
    {
        $this->stripe()->billing->meterEvents->create([
            'event_name' => (string) config('stripe.billing.records_meter_event_name'),
            'payload' => ['stripe_customer_id' => $customerId, 'value' => (string) $count],
            'identifier' => $identifier,
            'timestamp' => $at->getTimestamp(),
        ]);
    }

    #[Override]
    public function grantCredits(string $customerId, int $credits, string $currency, string $category, ?DateTimeInterface $expiresAt, string $name, string $idempotencyKey): string
    {
        // Worth what the metered price charges for that many credits in the customer's currency.
        $params = [
            'customer' => $customerId,
            'name' => mb_substr($name, 0, 100),
            'category' => $category,
            'amount' => ['type' => 'monetary', 'monetary' => ['value' => $credits * $this->catalog->minorUnitsPerCredit($currency), 'currency' => strtolower($currency)]],
            'applicability_config' => ['scope' => ['price_type' => 'metered']],
        ];
        if ($expiresAt instanceof DateTimeInterface) {
            $params['expires_at'] = $expiresAt->getTimestamp();
        }

        return $this->stripe()->billing->creditGrants->create($params, ['idempotency_key' => $idempotencyKey])->id;
    }

    #[Override]
    public function meteredCredits(string $customerId, DateTimeInterface $from, DateTimeInterface $to): int
    {
        $meter = config('stripe.billing.meter_id');
        if (! is_string($meter) || $meter === '') {
            throw new RuntimeException('STRIPE_METER_ID is not set; run billing:seed-stripe.');
        }

        $total = 0;
        $summaries = $this->stripe()->billing->meters->allEventSummaries($meter, [
            'customer' => $customerId,
            'start_time' => $from->getTimestamp(),
            'end_time' => $to->getTimestamp(),
        ]);
        foreach ($summaries->autoPagingIterator() as $summary) {
            $total += (int) round((float) $summary->aggregated_value);
        }

        return $total;
    }

    #[Override]
    public function event(string $id): array
    {
        return $this->stripe()->events->retrieve($id)->toArray();
    }

    #[Override]
    public function subscription(string $id): array
    {
        return $this->stripe()->subscriptions->retrieve($id)->toArray();
    }

    #[Override]
    public function invoiceOfPayment(string $paymentIntentId): ?array
    {
        $paid = $this->stripe()->invoicePayments->all(['payment' => ['type' => 'payment_intent', 'payment_intent' => $paymentIntentId], 'limit' => 1])->data[0] ?? null;
        $invoice = $paid?->invoice;
        $id = is_string($invoice) ? $invoice : $invoice?->id;

        return is_string($id) ? $this->stripe()->invoices->retrieve($id)->toArray() : null;
    }

    private function stripe(): StripeClient
    {
        $key = config('stripe.platform_secret');
        if (! is_string($key) || $key === '') {
            throw new RuntimeException('STRIPE_SECRET is not set.');
        }

        return $this->client ??= new StripeClient(['api_key' => $key, 'api_base' => (string) config('stripe.api_base')]);
    }
}
