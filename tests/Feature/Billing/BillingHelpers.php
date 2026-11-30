<?php

declare(strict_types=1);

namespace Tests\Feature\Billing;

use App\Contracts\Billing\BillingGatewayContract;
use App\Domain\Credits\PricingCatalog;
use App\Jobs\Billing\ProcessStripeBillingEventJob;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\BillingCustomer;
use App\Models\StripeEvent;
use App\Support\Typed;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\Support\FakeBillingGateway;

/** A tenant with a Stripe customer and the catalog's prices, against the fake gateway. */
trait BillingHelpers
{
    use PlatformHelpers;

    protected FakeBillingGateway $stripe;

    protected function setUpBilling(): void
    {
        $this->stripe = new FakeBillingGateway;
        $this->app->instance(BillingGatewayContract::class, $this->stripe);
        config([
            'stripe.platform_secret' => 'sk_test_fake',
            'platform.packs.credits_2500.price' => 'price_2500',
            'platform.packs.credits_10000.price' => 'price_10000',
            'platform.packs.credits_50000.price' => 'price_50000',
            'platform.plans.api_business.price' => 'price_business',
            'platform.plans.api_business.metered_price' => 'price_business_metered',
            'platform.plans.records_addon.price' => 'price_records',
            'platform.plans.records_addon.metered_price' => 'price_records_metered',
        ]);
        $this->app->forgetInstance(PricingCatalog::class);
    }

    /** @param array<string, mixed> $fields */
    protected function billed(ApiTenant $tenant, array $fields = []): BillingCustomer
    {
        $customer = BillingCustomer::forTenant($tenant);
        $customer->forceFill(['stripe_customer_id' => 'cus_'.$tenant->id, ...Typed::keyed($fields)])->save();

        return $customer->refresh();
    }

    /**
     * An invoice.paid event as Stripe would have it, recorded for the gateway to read back.
     *
     * @param  list<array<string, mixed>>  $lines
     * @return array{id: string, object: string, customer: string, number: string, currency: string, amount_paid: int, lines: array{data: list<array<string, mixed>>}}
     */
    protected function paidInvoice(string $eventId, string $invoiceId, string $customer, array $lines, int $amount = 9000): array
    {
        $invoice = ['id' => $invoiceId, 'object' => 'invoice', 'customer' => $customer, 'number' => 'HT-'.$invoiceId, 'currency' => 'usd', 'amount_paid' => $amount, 'lines' => ['data' => $lines]];
        $this->stripe->events[$eventId] = ['id' => $eventId, 'type' => 'invoice.paid', 'data' => ['object' => $invoice]];

        return $invoice;
    }

    /** Stripe delivered $eventId: recorded, then handled by the billing job as the queue would. */
    protected function deliver(string $eventId): void
    {
        $type = $this->stripe->events[$eventId]['type'] ?? null;
        $type = is_string($type) ? $type : 'unknown';
        StripeEvent::query()->firstOrCreate(['source' => 'billing', 'id' => $eventId], ['type' => $type, 'received_at' => now()]);
        dispatch_sync(new ProcessStripeBillingEventJob($eventId));
    }

    /** @return array{pricing: array{price_details: array{price: string}}, quantity: int, period: array{start: int, end: int}} mixed> an invoice line for a price, in the 2026 shape */
    protected function line(string $price, int $quantity = 1, ?int $periodEnd = null): array
    {
        return ['pricing' => ['price_details' => ['price' => $price]], 'quantity' => $quantity, 'period' => ['start' => now()->getTimestamp(), 'end' => $periodEnd ?? now()->addMonth()->getTimestamp()]];
    }
}
