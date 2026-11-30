<?php

declare(strict_types=1);

namespace Tests\Feature\Billing;

use App\Enums\Platform\ApiTenantStatus;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\BillingCustomer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Override;
use Tests\TestCase;

/** The billing profile saved in the dashboard reaches the Stripe customer, and the dashboard opens Stripe's pages. */
final class TaxProfileSyncTest extends TestCase
{
    use BillingHelpers;
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBilling();
    }

    public function test_saving_the_profile_syncs_name_address_and_exemption_to_stripe(): void
    {
        [$owner, $tenant] = $this->portalAccount();
        $this->billed($tenant, ['tax_status' => 'exempt']);

        $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => time()])
            ->putJson('/portal/api/developer/billing/profile', [
                'legal_name' => 'Gulf Estimates LLC', 'line1' => '1 Beach Blvd', 'city' => 'Gulfport', 'region' => 'MS',
                'postal_code' => '39501', 'country' => 'us', 'monthly_cap' => 20000, 'auto_topup_threshold' => 500, 'auto_topup_pack' => 'credits_10000',
            ])
            ->assertOk()
            ->assertJsonPath('missing', [])
            ->assertJsonPath('monthly_cap', 20000);

        $this->assertCount(1, $this->stripe->taxSyncs);
        $sync = $this->stripe->taxSyncs[0] ?? $this->fail('the profile never reached Stripe');
        $this->assertSame('cus_'.$tenant->id, $sync['customer']);
        $this->assertSame('Gulf Estimates LLC', $sync['account']->legalName);
        $this->assertSame(['line1' => '1 Beach Blvd', 'city' => 'Gulfport', 'region' => 'MS', 'postal_code' => '39501', 'country' => 'US'], $sync['account']->address);
        $this->assertTrue($sync['account']->taxExempt);
        $customer = BillingCustomer::query()->sole();
        $this->assertSame('credits_10000', $customer->auto_topup_pack);
        $this->assertSame('US', $customer->country);
    }

    public function test_the_tax_id_reaches_stripe_once_is_replaced_when_it_changes_and_a_refused_one_is_explained(): void
    {
        [$owner, $tenant] = $this->portalAccount();
        $this->billed($tenant);
        $as = $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => time()]);
        $profile = ['legal_name' => 'Estimaciones del Golfo SA de CV', 'line1' => 'Av. Reforma 1', 'postal_code' => '06600', 'country' => 'MX'];

        $as->putJson('/portal/api/developer/billing/profile', [...$profile, 'tax_id' => 'EGO 010101 AB1'])->assertOk();
        $as->putJson('/portal/api/developer/billing/profile', [...$profile, 'tax_id' => 'EGO 010101 AB1'])->assertOk();
        $this->assertSame([['customer' => 'cus_'.$tenant->id, 'type' => 'mx_rfc', 'value' => 'EGO010101AB1']], array_values($this->stripe->taxIds));

        $as->putJson('/portal/api/developer/billing/profile', [...$profile, 'tax_id' => 'EGO020202CD2'])->assertOk();
        $this->assertSame(['EGO020202CD2'], array_column(array_values($this->stripe->taxIds), 'value'), 'the old one is removed');

        $this->stripe->rejectsTaxId = true;
        $as->putJson('/portal/api/developer/billing/profile', [...$profile, 'tax_id' => 'NOT-AN-RFC'])
            ->assertStatus(422)
            ->assertJsonPath('errors.tax_id.0', 'Stripe does not accept this tax id for MX. Check the number.');
    }

    public function test_the_dashboard_opens_checkout_card_and_invoices_and_explains_a_missing_profile(): void
    {
        [$owner, $tenant] = $this->portalAccount();
        $customer = $this->billed($tenant);
        $as = $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => time()]);

        $as->postJson('/portal/api/developer/billing/checkout', ['pack' => 'credits_2500'])->assertStatus(422)->assertJsonPath('code', 'billing_profile_incomplete');
        $customer->forceFill(['legal_name' => 'Gulf', 'address' => ['line1' => '1 Beach', 'postal_code' => '39501', 'country' => 'US']])->save();
        $as->postJson('/portal/api/developer/billing/checkout', ['pack' => 'credits_2500'])->assertOk()->assertJsonPath('url', 'https://checkout.stripe.com/c/pay/cs_test_1');
        $as->postJson('/portal/api/developer/billing/card')->assertOk()->assertJsonPath('url', 'https://checkout.stripe.com/c/pay/cs_setup');
        $this->assertSame(['setupCard', 'cus_'.$tenant->id, 'USD'], array_slice($this->stripe->calls[0] ?? [], 0, 3));
        $as->postJson('/portal/api/developer/billing/invoices')->assertOk()->assertJsonPath('url', 'https://billing.stripe.com/p/session/test');
        $as->get('/portal/developer/billing')->assertOk()->assertSee('credits_10000');
    }

    /** @return array{0: User, 1: ApiTenant} */
    private function portalAccount(): array
    {
        $tenant = $this->tenant(['origin' => 'portal', 'status' => ApiTenantStatus::Active]);
        $owner = User::query()->findOrFail($tenant->owner_user_id);
        $owner->forceFill(['active_profile' => 'developer'])->save();

        return [$owner, $tenant];
    }
}
