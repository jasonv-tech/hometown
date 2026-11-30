<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Contracts\Billing\BillingGatewayContract;
use App\Data\Billing\CheckoutPage;
use App\Domain\Credits\PricingCatalog;
use App\Exceptions\PublicApi\Problem;
use App\Models\Platform\ApiSubscription;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\BillingCustomer;
use Illuminate\Support\Facades\Cache;

/**
 * A Checkout page for a pack or a plan, from the dashboard or POST /v1/billing/checkout; the paid invoice
 * credits, never the page. A plan is bought once: an account that has it is refused, and a page still
 * open for it is handed out again.
 */
final readonly class StartCheckoutAction
{
    /** A plan's page lives 30 minutes in Stripe, and is handed out again for a minute less. */
    private const int OPEN_PAGE_MINUTES = 29;

    public function __construct(
        private EnsureStripeCustomerAction $stripeCustomer,
        private SyncStripeTaxProfileAction $taxProfile,
        private BillingGatewayContract $gateway,
        private PricingCatalog $catalog,
    ) {}

    /** @return array{id: string, url: string, expires_at: int, amount_total: int, currency: string} */
    public function execute(ApiTenant $tenant, string $pack, string $successUrl, string $cancelUrl): array
    {
        $product = $this->catalog->productForCheckout($pack);
        if ($product === null) {
            throw Problem::make('pack_unknown', "`{$pack}` is not a pack or plan. Use one of: ".implode(', ', $this->catalog->checkoutNames()).'.', 'pack');
        }

        $customer = BillingCustomer::forTenant($tenant);
        $missing = $customer->missingProfile();
        if ($missing !== []) {
            throw Problem::make('billing_profile_incomplete', 'The billing profile lacks the '.str_replace('_', ' ', implode(', ', $missing)).'. Complete it in the dashboard under Billing.');
        }

        if (! $this->catalog->isPlan($product)) {
            return $this->open($tenant, $customer, $product, $successUrl, $cancelUrl);
        }

        $this->refuseIfActive($tenant, $product, $pack);

        $lock = Cache::lock("checkout:{$tenant->id}:{$product}", 10);
        $lock->block(5);
        try {
            $open = Cache::get("checkout-page:{$tenant->id}:{$product}");
            if ($open instanceof CheckoutPage) {
                return $open->toArray();
            }

            $page = $this->open($tenant, $customer, $product, $successUrl, $cancelUrl);
            Cache::put("checkout-page:{$tenant->id}:{$product}", CheckoutPage::from($page), now()->addMinutes(self::OPEN_PAGE_MINUTES));

            return $page;
        } finally {
            $lock->release();
        }
    }

    private function refuseIfActive(ApiTenant $tenant, string $plan, string $pack): void
    {
        $active = ApiSubscription::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->where('plan', $plan)
            ->whereNotIn('status', ['canceled', 'incomplete_expired'])->exists();
        if ($active) {
            throw Problem::make('plan_active', "The account already has `{$pack}`. Change or cancel it from the billing portal in the dashboard.", 'pack');
        }
    }

    /** @return array{id: string, url: string, expires_at: int, amount_total: int, currency: string} */
    private function open(ApiTenant $tenant, BillingCustomer $customer, string $product, string $successUrl, string $cancelUrl): array
    {
        $this->taxProfile->execute($customer);

        return $this->gateway->checkout($this->stripeCustomer->execute($customer), $product, $customer->currency, $successUrl, $cancelUrl, [
            'billing_customer_id' => (string) $customer->id,
            'api_tenant_id' => (string) $tenant->id,
        ]);
    }
}
