<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Actions\Platform\ActivateRecordsAddonAction;
use App\Domain\Credits\PricingCatalog;
use App\Models\Platform\ApiSubscription;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\BillingCustomer;
use App\Support\StripeValue;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;

/** A subscription to the api_business plan or the Records add-on, kept as Stripe has it now. */
final readonly class SyncApiSubscriptionAction
{
    private const array LIVE = ['active', 'trialing', 'past_due'];

    public function __construct(
        private PricingCatalog $catalog,
        private ActivateRecordsAddonAction $recordsAddon,
    ) {}

    /** @param array<mixed> $subscription a subscription as Stripe has it now */
    public function execute(array $subscription): ?ApiSubscription
    {
        $customer = BillingCustomer::byStripeId(StripeValue::text($subscription['customer'] ?? null));
        $tenant = $customer?->tenant();
        $plan = $this->planOf($subscription);
        $id = StripeValue::text($subscription['id'] ?? null);
        if (! $customer instanceof BillingCustomer || ! $tenant instanceof ApiTenant || $plan === null || $id === '') {
            return null;
        }

        $status = StripeValue::text($subscription['status'] ?? 'incomplete');
        [$start, $end] = $this->periodOf($subscription);
        $cancelAt = StripeValue::int($subscription['cancel_at'] ?? 0);

        $row = ApiSubscription::query()->withoutGlobalScopes()->updateOrCreate(['stripe_subscription_id' => $id], [
            'api_tenant_id' => $tenant->id,
            'billing_customer_id' => $customer->id,
            'plan' => $plan,
            'status' => mb_substr($status, 0, 20),
            'current_period_start' => $start,
            'current_period_end' => $end,
            'included_credits' => $plan === 'api_business' ? $this->catalog->includedCredits($plan) : 0,
            'cancel_at' => $cancelAt > 0 ? Date::createFromTimestamp($cancelAt) : null,
        ]);

        if ($plan === 'records_addon') {
            $on = in_array($status, self::LIVE, true);
            if ($tenant->records_addon !== $on) {
                ($this->recordsAddon)($tenant, $on);
            }
        }

        return $row;
    }

    /** @param array<mixed> $subscription */
    private function planOf(array $subscription): ?string
    {
        foreach ($this->items($subscription) as $item) {
            $price = is_array($item['price'] ?? null) ? StripeValue::text($item['price']['id'] ?? null) : StripeValue::text($item['price'] ?? null);
            $product = $this->catalog->productForPrice($price);
            if ($product !== null && $this->catalog->isPlan($product)) {
                return $product;
            }
        }

        return null;
    }

    /**
     * The period of the subscription, which the API keeps on each item since 2025.
     *
     * @param  array<mixed>  $subscription
     * @return array{0: Carbon|null, 1: Carbon|null}
     */
    private function periodOf(array $subscription): array
    {
        $item = $this->items($subscription)[0] ?? [];
        $start = StripeValue::int($item['current_period_start'] ?? $subscription['current_period_start'] ?? 0);
        $end = StripeValue::int($item['current_period_end'] ?? $subscription['current_period_end'] ?? 0);

        return [$start > 0 ? Date::createFromTimestamp($start) : null, $end > 0 ? Date::createFromTimestamp($end) : null];
    }

    /**
     * @param  array<mixed>  $subscription
     * @return list<array<mixed>>
     */
    private function items(array $subscription): array
    {
        $items = is_array($subscription['items'] ?? null) && is_array($subscription['items']['data'] ?? null) ? $subscription['items']['data'] : [];

        return array_values(array_filter($items, is_array(...)));
    }
}
