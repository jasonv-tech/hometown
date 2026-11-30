<?php

declare(strict_types=1);

namespace Tests\Feature\Billing;

use App\Actions\Credits\GrantCreditsAction;
use App\Actions\Credits\ReserveCreditsAction;
use App\Actions\Credits\SettleCreditHoldAction;
use App\Domain\Credits\MonthlyCapReached;
use App\Models\Platform\CreditHold;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Override;
use Tests\TestCase;

/** The monthly cap: the lower of the tenant's and the billing customer's wins, inside the reservation, and the month is the tenant's. */
final class MonthlyCapEnforcementTest extends TestCase
{
    use BillingHelpers;
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPlatform();
        $this->setUpBilling();
    }

    public function test_an_estimate_past_the_cap_answers_402_monthly_cap_reached(): void
    {
        $this->travelTo(Date::parse('2026-10-20 15:00', 'America/Chicago'));
        $tenant = $this->tenant(['monthly_credit_cap' => 15]);
        $this->fund($tenant, 1000);
        [, $secret] = $this->key($tenant);
        $this->readings = [$this->reading(), $this->reading()];

        $this->estimate($secret)->assertOk();
        $this->estimate($secret)
            ->assertStatus(402)
            ->assertJsonPath('code', 'monthly_cap_reached')
            ->assertJsonPath('resets_at', '2026-11-01T00:00:00-05:00');
        $this->assertSame(990, $tenant->creditBalance());
    }

    public function test_a_tenant_cap_counts_only_that_tenants_calls_when_a_customer_pays_for_two(): void
    {
        $capped = $this->tenant(['monthly_credit_cap' => 20]);
        $customer = $this->billed($capped);
        $sibling = $this->tenant();
        $sibling->forceFill(['billing_customer_id' => $customer->id])->save();
        $this->fund($capped, 1000);

        resolve(SettleCreditHoldAction::class)->execute($sibling, resolve(ReserveCreditsAction::class)->execute($sibling, 15), 'api', null, null, null);
        resolve(ReserveCreditsAction::class)->execute($sibling, 15);

        $this->assertInstanceOf(CreditHold::class, resolve(ReserveCreditsAction::class)->execute($capped, 15), "the sibling's spending and open holds are not this tenant's");
        $this->expectException(MonthlyCapReached::class);
        resolve(ReserveCreditsAction::class)->execute($capped, 10);
    }

    public function test_the_customer_cap_counts_settled_and_held_credits_and_the_lower_cap_wins(): void
    {
        $tenant = $this->tenant(['monthly_credit_cap' => 1000]);
        $this->billed($tenant, ['monthly_cap_credits' => 25]);
        $this->fund($tenant, 1000);

        $settled = resolve(ReserveCreditsAction::class)->execute($tenant, 10);
        resolve(SettleCreditHoldAction::class)->execute($tenant, $settled, 'api', null, null, null);
        $this->assertInstanceOf(CreditHold::class, resolve(ReserveCreditsAction::class)->execute($tenant, 10));

        try {
            resolve(ReserveCreditsAction::class)->execute($tenant, 10);
            $this->fail('A reservation past the customer cap went through.');
        } catch (MonthlyCapReached $monthlyCapReached) {
            $this->assertSame(25, $monthlyCapReached->cap);
            $this->assertSame(20, $monthlyCapReached->spent);
            $this->assertSame('billing', $monthlyCapReached->whose);
        }

        $this->assertInstanceOf(CreditHold::class, resolve(ReserveCreditsAction::class)->execute($tenant, 5), 'exactly at the cap is allowed');
    }

    public function test_the_cap_resets_on_the_first_in_the_tenant_time_zone(): void
    {
        $this->travelTo(Date::parse('2026-10-31 22:00', 'America/Chicago'));
        $tenant = $this->tenant();
        $this->billed($tenant, ['monthly_cap_credits' => 10]);
        $this->fund($tenant, 1000);
        resolve(SettleCreditHoldAction::class)->execute($tenant, resolve(ReserveCreditsAction::class)->execute($tenant, 10), 'api', null, null, null);

        // 04:59 UTC on November 1: a month counted in UTC would have reset already.
        $this->travelTo(Date::parse('2026-10-31 23:59', 'America/Chicago'));
        $this->assertThrows(fn (): ?CreditHold => resolve(ReserveCreditsAction::class)->execute($tenant, 1), MonthlyCapReached::class);

        $this->travelTo(Date::parse('2026-11-01 00:01', 'America/Chicago'));
        $this->assertInstanceOf(CreditHold::class, resolve(ReserveCreditsAction::class)->execute($tenant, 10));
    }

    public function test_test_keys_and_null_caps_are_never_capped(): void
    {
        $tenant = $this->tenant(['monthly_credit_cap' => 0]);
        $this->fund($tenant, 100);
        resolve(GrantCreditsAction::class)->execute($tenant, 100, null, 'admin', 'test-env', environment: 'test');

        $this->assertInstanceOf(CreditHold::class, resolve(ReserveCreditsAction::class)->execute($tenant, 10, 'test'));
        $this->assertThrows(fn (): ?CreditHold => resolve(ReserveCreditsAction::class)->execute($tenant, 1), MonthlyCapReached::class);
    }
}
