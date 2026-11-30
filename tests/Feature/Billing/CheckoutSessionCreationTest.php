<?php

declare(strict_types=1);

namespace Tests\Feature\Billing;

use App\Actions\Billing\ReadPurchaseOptionsAction;
use App\Enums\Platform\ApiKeyEnvironment;
use App\Enums\Platform\ApiKeyScope;
use App\Models\Platform\ApiSubscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Override;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/** POST /v1/billing/checkout: a Checkout page for a live key with billing:manage and a complete profile, and nothing else. */
final class CheckoutSessionCreationTest extends TestCase
{
    use BillingHelpers;
    use RefreshDatabase;

    private const array PROFILE = ['legal_name' => 'Gulf Estimates LLC', 'address' => ['line1' => '1 Beach Blvd', 'postal_code' => '39501', 'country' => 'US']];

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPlatform();
        $this->setUpBilling();
    }

    public function test_a_live_key_opens_a_checkout_for_a_pack(): void
    {
        $tenant = $this->tenant();
        $this->billed($tenant, self::PROFILE);
        [, $secret] = $this->key($tenant);

        $this->checkout($secret, ['pack' => 'credits_10000'])
            ->assertCreated()
            ->assertJsonPath('object', 'checkout_session')
            ->assertJsonPath('pack', 'credits_10000')
            ->assertJsonPath('amount_cents', 9000)
            ->assertJsonPath('currency', 'USD')
            ->assertJsonPath('url', 'https://checkout.stripe.com/c/pay/cs_test_1')
            ->assertJsonPath('expires_at', '2027-01-15T08:00:00+00:00');

        $this->assertSame([['credits_10000', (string) $tenant->id]], array_map(static fn (array $c): array => [$c['product'], $c['metadata']['api_tenant_id'] ?? null], $this->stripe->checkouts));
        $this->assertCount(1, $this->stripe->taxSyncs, 'the tax profile reaches Stripe before the page opens');
    }

    public function test_an_account_billed_in_pesos_sees_and_pays_its_prices_in_pesos(): void
    {
        $tenant = $this->tenant();
        $this->billed($tenant, [...self::PROFILE, 'currency' => 'MXN']);
        [, $secret] = $this->key($tenant);

        $this->checkout($secret, ['pack' => 'credits_10000'])->assertCreated()->assertJsonPath('currency', 'MXN');
        $this->assertSame(['MXN'], array_column($this->stripe->checkouts, 'currency'));

        $offer = resolve(ReadPurchaseOptionsAction::class)->execute($tenant);
        $this->assertSame('MXN', $offer['currency']);
        $this->assertContains(['name' => 'credits_10000', 'credits' => 10000, 'amount_cents' => 9000 * 18], $offer['packs']);
    }

    public function test_the_api_names_of_plans_map_to_the_catalog(): void
    {
        $tenant = $this->tenant();
        $this->billed($tenant, self::PROFILE);
        [, $secret] = $this->key($tenant);

        $this->checkout($secret, ['pack' => 'plan_api_business'])->assertCreated();
        $this->checkout($secret, ['pack' => 'addon_records'])->assertCreated();

        $this->assertSame(['api_business', 'records_addon'], array_column($this->stripe->checkouts, 'product'));
    }

    public function test_a_test_key_is_refused(): void
    {
        $tenant = $this->tenant();
        $this->billed($tenant, self::PROFILE);
        [, $secret] = $this->key($tenant, ApiKeyEnvironment::Test);

        $this->checkout($secret, ['pack' => 'credits_2500'])->assertStatus(403)->assertJsonPath('code', 'test_key_on_live_route');
        $this->assertSame([], $this->stripe->checkouts);
    }

    public function test_an_unknown_pack_and_an_incomplete_profile_are_refused(): void
    {
        $tenant = $this->tenant();
        $customer = $this->billed($tenant);
        [, $secret] = $this->key($tenant);

        $this->checkout($secret, ['pack' => 'credits_1'])->assertStatus(422)->assertJsonPath('code', 'pack_unknown')->assertJsonPath('param', 'pack');
        $this->checkout($secret, ['pack' => 'credits_2500'])->assertStatus(422)->assertJsonPath('code', 'billing_profile_incomplete')
            ->assertJsonPath('detail', 'The billing profile lacks the legal name, address. Complete it in the dashboard under Billing.');
        $customer->forceFill(self::PROFILE)->save();
        $this->checkout($secret, ['pack' => 'credits_2500'])->assertCreated();
    }

    public function test_a_plan_is_bought_once_and_its_open_page_is_handed_out_again(): void
    {
        $tenant = $this->tenant();
        $this->billed($tenant, self::PROFILE);
        [, $secret] = $this->key($tenant);

        $first = $this->checkout($secret, ['pack' => 'plan_api_business'])->assertCreated()->json('url');
        $second = $this->checkout($secret, ['pack' => 'plan_api_business'])->assertCreated()->json('url');
        $this->assertSame($first, $second, 'two tabs never open two subscriptions');
        $this->assertCount(1, $this->stripe->checkouts);

        ApiSubscription::query()->withoutGlobalScopes()->create(['api_tenant_id' => $tenant->id, 'billing_customer_id' => $tenant->refresh()->billing_customer_id, 'stripe_subscription_id' => 'sub_business', 'plan' => 'api_business', 'status' => 'active', 'included_credits' => 12000]);
        $this->checkout($secret, ['pack' => 'plan_api_business'])->assertStatus(409)->assertJsonPath('code', 'plan_active')->assertJsonPath('param', 'pack');
        $this->checkout($secret, ['pack' => 'credits_2500'])->assertCreated();
        $this->checkout($secret, ['pack' => 'credits_2500'])->assertCreated();
        $this->assertCount(3, $this->stripe->checkouts, 'packs can be bought again and again');
    }

    public function test_a_key_without_billing_manage_is_refused(): void
    {
        $tenant = $this->tenant();
        $this->billed($tenant, self::PROFILE);
        [, $secret] = $this->key($tenant, scopes: [ApiKeyScope::EstimatesWrite->value]);

        $this->checkout($secret, ['pack' => 'credits_2500'])->assertStatus(403)->assertJsonPath('code', 'scope_missing');
    }

    public function test_urls_must_be_https(): void
    {
        $tenant = $this->tenant();
        $this->billed($tenant, self::PROFILE);
        [, $secret] = $this->key($tenant);

        $this->checkout($secret, ['pack' => 'credits_2500', 'success_url' => 'http://example.com/ok'])->assertStatus(422)->assertJsonPath('code', 'validation_failed');
    }

    /**
     * @param  array<string, string>  $body
     * @return TestResponse<Response>
     */
    private function checkout(string $secret, array $body): TestResponse
    {
        return $this->api('POST', 'billing/checkout', $secret, [...['success_url' => 'https://example.com/ok', 'cancel_url' => 'https://example.com/no'], ...$body], ['Idempotency-Key' => (string) Str::uuid()]);
    }
}
