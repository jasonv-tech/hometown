<?php

declare(strict_types=1);

namespace Tests\Feature\Offer;

use App\Actions\Entitlements\EntitlementWriter;
use App\Enums\Entitlements\EntitlementSource;
use App\Models\User;
use App\Support\Offer;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Override;
use Tests\TestCase;

/**
 * "Free until December 1" ends at midnight in Mississippi, where the pros are. More in
 * docs/internal/audit/FreeAccessEndsAtMidnightInMississippiTest.md.
 */
final class FreeAccessEndsAtMidnightInMississippiTest extends TestCase
{
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('offer.free_until', '2026-12-01');
    }

    public function test_the_evening_of_november_30_is_still_free(): void
    {
        $this->travelTo($this->chicago('2026-11-30 20:00'));

        $this->assertTrue(Offer::isFree(), 'free access ended at 6 p.m. on November 30 in Mississippi');
        $this->assertTrue(User::factory()->create(['is_contractor' => true])->hasTier1());
    }

    public function test_it_ends_at_midnight_in_mississippi(): void
    {
        $this->travelTo($this->chicago('2026-12-01 00:00:01'));

        $this->assertFalse(Offer::isFree());
    }

    public function test_the_app_and_the_copy_get_the_same_moment(): void
    {
        $this->travelTo($this->chicago('2026-11-20 12:00'));

        $this->assertSame('2026-12-01T06:00:00+00:00', Offer::freeUntil()?->toIso8601String());
        $this->assertSame('December 1', Offer::freeUntilLabel());
        $this->assertSame('December 1, 2026', Offer::freeUntilLongLabel());
    }

    public function test_a_month_kept_free_ends_at_midnight_in_mississippi_too(): void
    {
        $this->travelTo($this->chicago('2026-11-20 12:00'));
        $until = Offer::freeUntil()?->addMonth();
        $pro = User::factory()->create(['is_contractor' => true]);
        // The way the admin panel keeps a pro free: the date on the account and the right it gives.
        $pro->forceFill(['app_tier2_free_until' => $until])->save();
        resolve(EntitlementWriter::class)->grant($pro, 'bundle.workforce', EntitlementSource::Admin, 'admin:keep-free:'.$pro->id, $until);

        $this->travelTo($this->chicago('2026-12-31 23:00'));
        $this->assertTrue($pro->refresh()->hasTier2(), 'the extension ended before midnight');

        $this->travelTo($this->chicago('2027-01-01 00:00:01'));
        $this->assertFalse($pro->refresh()->hasTier2());
    }

    private function chicago(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse($time, 'America/Chicago');
    }
}
