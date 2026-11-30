<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Domain\Credits\PricingCatalog;
use App\Models\Platform\ApiSubscription;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\BillingCustomer;

/**
 * What the dashboard's billing page shows about buying: the profile, the card, the cap, the top-up and the catalog.
 *
 * @phpstan-type Price array{name: string, amount_cents: int, included: int}
 * @phpstan-type Offer array{ready: bool, profile: array{legal_name: string, tax_id: string, line1: string, line2: string, city: string, region: string, postal_code: string, country: string}, missing: list<'address'|'country'|'legal_name'>, card_on_file: bool, monthly_cap: int|null, auto_topup: array{threshold: int|null, pack: string|null}, currency: string, packs: list<array{name: string, credits: int, amount_cents: int}>, plans: list<Price>, subscriptions: list<array{plan: string, status: string, renews_at: string|null}>}
 */
final readonly class ReadPurchaseOptionsAction
{
    public function __construct(private PricingCatalog $catalog) {}

    /**
     * What the billing page shows about buying; amounts are in the minor unit of the account's currency.
     *
     * @return Offer
     */
    public function execute(ApiTenant $tenant): array
    {
        $customer = BillingCustomer::forTenant($tenant);
        $address = $customer->address ?? [];
        // Stripe scales each price by what a credit costs in the account's currency (StripeCatalogSeeder).
        $scale = $this->catalog->minorUnitsPerCredit($customer->currency);

        return [
            'ready' => is_string(config('stripe.platform_secret')) && config('stripe.platform_secret') !== '',
            'profile' => [
                'legal_name' => $customer->legal_name ?? '', 'tax_id' => $customer->tax_id ?? '',
                'line1' => $address['line1'] ?? '', 'line2' => $address['line2'] ?? '', 'city' => $address['city'] ?? '',
                'region' => $address['region'] ?? '', 'postal_code' => $address['postal_code'] ?? '', 'country' => $address['country'] ?? (string) $customer->country,
            ],
            'missing' => $customer->missingProfile(),
            'card_on_file' => $customer->card_on_file,
            'monthly_cap' => $customer->monthly_cap_credits,
            'auto_topup' => ['threshold' => $customer->auto_topup_threshold, 'pack' => $customer->auto_topup_pack],
            'currency' => strtoupper($customer->currency),
            'packs' => array_map(fn (string $pack): array => ['name' => $pack, 'credits' => $this->catalog->packCredits($pack), 'amount_cents' => $this->catalog->packAmountCents($pack) * $scale], $this->catalog->packNames()),
            'plans' => array_map(fn (string $name, string $plan): array => [
                'name' => $name,
                'amount_cents' => $this->catalog->planAmountCents($plan) * $scale,
                // The plan includes credits, the add-on records.
                'included' => $this->catalog->includedCredits($plan) + $this->catalog->includedRecords($plan),
            ], array_keys($this->catalog->checkoutPlans()), $this->catalog->checkoutPlans()),
            'subscriptions' => array_values(ApiSubscription::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->whereNotIn('status', ['canceled', 'incomplete_expired'])->get()
                ->map(static fn (ApiSubscription $s): array => ['plan' => $s->plan, 'status' => $s->status, 'renews_at' => $s->current_period_end?->toIso8601String()])->all()),
        ];
    }
}
