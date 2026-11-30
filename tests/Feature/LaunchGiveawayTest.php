<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\ProvisionBusinessLineJob;
use App\Models\User;
use App\Support\Offer;
use App\Support\Typed;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Config;
use Override;
use Tests\TestCase;

/**
 * Every account gets the full paid tier for nothing until a fixed date. The thing worth guarding is not that it turns
 * on, it is that it turns off cleanly, that it never shortens a grant somebody already holds, and that a bad date in
 * the environment fails closed rather than handing the platform away by accident.
 */
final class LaunchGiveawayTest extends TestCase
{
    use RefreshDatabase;

    #[Override]
    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_every_account_has_the_paid_tier_while_the_giveaway_runs(): void
    {
        $this->freeUntil('2026-12-01');
        CarbonImmutable::setTestNow('2026-08-14 12:00:00');

        // A brand new account: no purchase, no promo, no card.
        $user = User::factory()->create([
            'app_tier1_active' => false,
            'app_tier2_active' => false,
            'app_tier1_free_until' => null,
            'app_tier2_free_until' => null,
        ]);

        $this->assertTrue($user->hasTier1());
        $this->assertTrue($user->hasTier2());
    }

    public function test_access_ends_on_its_own_the_day_the_giveaway_closes(): void
    {
        $this->freeUntil('2026-12-01');
        $user = User::factory()->create([
            'app_tier1_active' => false,
            'app_tier2_active' => false,
            'app_tier1_free_until' => null,
            'app_tier2_free_until' => null,
        ]);

        // Mississippi time: that is where "December 1" is meant.
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-30 23:59:00', 'America/Chicago'));
        $this->assertTrue($user->hasTier2(), 'still free the night before');

        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-01 00:00:01', 'America/Chicago'));
        $this->assertFalse($user->hasTier2(), 'over on December 1, with nothing to revoke');
        $this->assertFalse($user->hasTier1());
    }

    public function test_a_paying_subscriber_keeps_access_after_the_giveaway_ends(): void
    {
        $this->freeUntil('2026-12-01');
        CarbonImmutable::setTestNow('2026-12-02 09:00:00');

        $user = User::factory()->create(['app_tier2_active' => true]);

        $this->assertTrue($user->hasTier2());
    }

    public function test_a_longer_personal_grant_outlives_the_giveaway(): void
    {
        // Somebody promised six months in July must still have them in
        // December. The giveaway is OR'd in, never written to the user, so it
        // cannot shorten what they already hold.
        $this->freeUntil('2026-12-01');
        CarbonImmutable::setTestNow('2026-12-15 09:00:00');

        $user = User::factory()->create([
            'app_tier2_active' => false,
            'app_tier2_free_until' => CarbonImmutable::parse('2027-01-31'),
        ]);

        $this->assertTrue($user->hasTier2());
    }

    public function test_an_empty_date_means_no_giveaway(): void
    {
        $this->freeUntil('');
        $user = User::factory()->create([
            'app_tier1_active' => false,
            'app_tier2_active' => false,
            'app_tier1_free_until' => null,
            'app_tier2_free_until' => null,
        ]);

        $this->assertFalse($user->hasTier1());
        $this->assertFalse($user->hasTier2());
        $this->assertFalse(Offer::isFree());
    }

    public function test_a_malformed_date_fails_closed_rather_than_giving_the_platform_away(): void
    {
        $this->freeUntil('next tuesday-ish');

        $this->assertNull(Offer::freeUntil());
        $this->assertFalse(Offer::isFree());
    }

    public function test_the_api_reports_the_giveaway_to_the_app(): void
    {
        $this->freeUntil('2026-12-01');
        CarbonImmutable::setTestNow('2026-08-14 12:00:00');

        $user = User::factory()->create([
            'app_tier1_active' => false,
            'app_tier2_active' => false,
        ]);

        // This endpoint is the "mirror" half of the app's store-OR-server
        // entitlement check. If it does not say yes, the phone still shows a
        // paywall no matter what the database thinks.
        $this->actingAs($user, 'sanctum')
            ->getJson('/api/subscription')
            ->assertOk()
            ->assertJsonPath('data.tier1_active', true)
            ->assertJsonPath('data.tier2_active', true);
    }

    public function test_the_api_tells_the_app_this_is_a_giveaway_not_a_purchase(): void
    {
        $this->freeUntil('2026-12-01');
        CarbonImmutable::setTestNow('2026-08-14 12:00:00');

        $granted = User::factory()->create([
            'app_tier1_active' => false,
            'app_tier2_active' => false,
        ]);

        // Without this the app shows "Manage subscription" and sends someone
        // who never bought anything to the App Store to cancel it.
        $this->actingAs($granted, 'sanctum')
            ->getJson('/api/subscription')
            ->assertOk()
            ->assertJsonPath('data.is_subscriber', false)
            // Midnight in Mississippi, where "December 1" is meant.
            ->assertJsonPath('data.free_until', '2026-12-01T06:00:00+00:00');
    }

    public function test_a_real_subscriber_is_reported_as_one(): void
    {
        $this->freeUntil('2026-12-01');
        CarbonImmutable::setTestNow('2026-08-14 12:00:00');

        $payer = User::factory()->create(['app_tier2_active' => true]);

        $this->actingAs($payer, 'sanctum')
            ->getJson('/api/subscription')
            ->assertOk()
            ->assertJsonPath('data.is_subscriber', true);
    }

    public function test_free_until_reports_the_longer_of_the_giveaway_and_a_personal_grant(): void
    {
        $this->freeUntil('2026-12-01');
        CarbonImmutable::setTestNow('2026-08-14 12:00:00');

        $user = User::factory()->create([
            'app_tier2_active' => false,
            'app_tier2_free_until' => CarbonImmutable::parse('2027-01-31'),
        ]);

        // "Free until December 1" would be untrue here and cost the renewal conversation two months early.
        $this->actingAs($user, 'sanctum')
            ->getJson('/api/subscription')
            ->assertOk()
            ->assertJsonPath('data.free_until', '2027-01-31T00:00:00+00:00');
    }

    public function test_the_giveaway_actually_provisions_the_phone_number(): void
    {
        // The whole bet is the phone number: everyone gets the line and all the features, and the line becomes too
        // important to drop. This endpoint reads the granted access, not the raw paid column, so a granted account
        // gets the line too.
        Bus::fake();
        $this->freeUntil('2026-12-01');
        CarbonImmutable::setTestNow('2026-08-14 12:00:00');

        $user = User::factory()->create([
            'app_tier1_active' => false,
            'app_tier2_active' => false,
            'phone' => '+12285550142',
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/settings/phone')
            ->assertOk();

        Bus::assertDispatched(ProvisionBusinessLineJob::class);
    }

    public function test_no_giveaway_means_no_free_phone_number(): void
    {
        Bus::fake();
        $this->freeUntil('');

        $user = User::factory()->create([
            'app_tier1_active' => false,
            'app_tier2_active' => false,
            'phone' => '+12285550142',
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/settings/phone')
            ->assertOk();

        Bus::assertNotDispatched(ProvisionBusinessLineJob::class);
    }

    public function test_the_date_the_site_advertises_is_the_date_access_actually_ends(): void
    {
        // The web copy keeps its own copy of this label, because it is a static React bundle with no access to config.
        // That is exactly how a page ends up promising December 1 while access dies in November, so the two are pinned
        // together here.
        $this->freeUntil(Typed::stringOrNull(config('offer.free_until')));

        $offerModule = base_path('resources/js/web/lib/offer.ts');
        $this->assertFileExists($offerModule);

        $source = file_get_contents($offerModule);
        $this->assertStringContainsString(
            "'".Offer::freeUntilLabel()."'",
            (string) $source,
            'resources/js/web/lib/offer.ts advertises a different date than config/offer.php grants',
        );
    }

    private function freeUntil(?string $date): void
    {
        Config::set('offer.free_until', $date);
    }
}
