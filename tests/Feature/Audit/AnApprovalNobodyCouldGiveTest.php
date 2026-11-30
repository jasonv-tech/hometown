<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Actions\Contractors\ApproveContractorAction;
use App\Models\Company;
use App\Models\User;
use App\Models\UsLocation;
use App\Services\GeoDistanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Twelve contractors signed up and not one of them could be approved. Approve was pressed on eleven of them in
 * twenty-three seconds; every POST redirected back and every one stayed pending. The cause was on both sides. More in
 * docs/internal/audit/AnApprovalNobodyCouldGiveTest.md.
 */
final class AnApprovalNobodyCouldGiveTest extends TestCase
{
    use RefreshDatabase;

    // The override the refusal has always promised

    public function test_an_incomplete_contractor_is_still_refused_by_default(): void
    {
        $contractor = $this->contractor();

        $this->actingAs($this->admin())
            ->post("/dashboard/v2/pending-contractors/{$contractor->id}/approve")
            ->assertRedirect();

        $this->assertSame(
            User::CONTRACTOR_STATUS_PENDING,
            $contractor->refresh()->contractor_status,
            'the gate stopped working; an incomplete profile was approved silently',
        );
    }

    public function test_the_refusal_names_what_is_missing(): void
    {
        $contractor = $this->contractor();

        $this->actingAs($this->admin())
            ->post("/dashboard/v2/pending-contractors/{$contractor->id}/approve")
            ->assertSessionHas('error', fn (string $e): bool => str_contains($e, 'Missing:'));
    }

    public function test_force_approves_the_same_contractor(): void
    {
        $contractor = $this->contractor();

        // The admin goes ahead on both counts: the profile, and no ID yet.
        $this->actingAs($this->admin())
            ->post("/dashboard/v2/pending-contractors/{$contractor->id}/approve", ['force' => 1, 'without_id' => 1])
            ->assertRedirect();

        $this->assertSame(
            User::CONTRACTOR_STATUS_APPROVED,
            $contractor->refresh()->contractor_status,
            'the override the error message promises still does not work',
        );
    }

    /**
     * The whole point of approving: the company becomes findable. An approval
     * that leaves is_active false is the bug this replaced.
     */
    public function test_approving_activates_the_company(): void
    {
        $contractor = $this->contractor();

        $this->actingAs($this->admin())
            ->post("/dashboard/v2/pending-contractors/{$contractor->id}/approve", ['force' => 1, 'without_id' => 1]);

        $this->assertTrue(
            (bool) $contractor->companies()->where('is_admin', false)->firstOrFail()->is_active,
            'approved, and still invisible to every customer search',
        );
    }

    // The ordering trap

    /**
     * Verifying is the other door to the same room: it switches the company on, and does not move the contractor out of
     * the only queue that can.
     */
    public function test_verifying_also_activates_the_company(): void
    {
        $contractor = $this->contractor();

        resolve(ApproveContractorAction::class)->execute($contractor, $this->admin(), despiteGaps: true, withoutId: true);

        $contractor->refresh();

        $this->assertSame(User::CONTRACTOR_VERIFICATION_STATUS_VERIFIED, $contractor->contractor_verification_status);
        $this->assertSame(
            User::CONTRACTOR_STATUS_APPROVED,
            $contractor->contractor_status,
            'the observer no longer mirrors verified to the legacy column',
        );
        $this->assertTrue(
            (bool) $contractor->companies()->where('is_admin', false)->firstOrFail()->is_active,
            'verified before approved: out of the pending queue with the company still off',
        );
    }

    // Coordinates

    /**
     * 29,738 ZIPs with coordinates sit in the platform's own table, read before Google.
     */
    public function test_a_zip_resolves_from_our_own_table(): void
    {
        UsLocation::create([
            'city' => 'Biloxi', 'state_name' => 'Mississippi', 'state_abbr' => 'MS',
            'zipcode' => '39531', 'latitude' => 30.3960, 'longitude' => -88.9285,
        ]);

        $coords = resolve(GeoDistanceService::class)->getCoordinatesCached('39531');

        $this->assertNotNull($coords, 'a ZIP we already have coordinates for came back empty');
        $this->assertEqualsWithDelta(30.3960, data_get($coords, 'lat'), 0.0001);
    }

    /**
     * A ZIP missing from the table falls through to Google, with the key config really defines
     * (services.google.maps_api_key), so the request is sent.
     */
    public function test_an_unknown_zip_falls_through_to_google_with_the_real_key(): void
    {
        config(['services.google.maps_api_key' => 'test-key']);

        Http::fake(['*maps.googleapis.com*' => Http::response([
            'results' => [['geometry' => ['location' => ['lat' => 30.1, 'lng' => -89.1]]]],
        ])]);

        $coords = resolve(GeoDistanceService::class)->getCoordinatesCached('99999');

        $this->assertNotNull($coords, 'the fallback never fired; the API key was not read');
        $this->assertEqualsWithDelta(30.1, data_get($coords, 'lat'), 0.0001);
        Http::assertSent(fn (Request $r): bool => $r['key'] === 'test-key');
        $this->assertTrue(Cache::has('geo_zip:99999'), 'a real hit should be remembered');
    }

    /**
     * And a miss must not be remembered. The old code cached the null that a
     * missing key produced, so one bad lookup poisoned that ZIP for a month.
     */
    public function test_a_miss_is_not_remembered(): void
    {
        config(['services.google.maps_api_key' => null]);
        $this->assertNull(resolve(GeoDistanceService::class)->getCoordinatesCached('88888'));
        $this->assertFalse(Cache::has('geo_zip:88888'));

        config(['services.google.maps_api_key' => 'test-key']);
        Http::fake(['*maps.googleapis.com*' => Http::response([
            'results' => [['geometry' => ['location' => ['lat' => 30.2, 'lng' => -89.2]]]],
        ])]);

        $coords = resolve(GeoDistanceService::class)->getCoordinatesCached('88888');
        $this->assertEqualsWithDelta(30.2, data_get($coords, 'lat'), 0.0001);
    }

    private function admin(): User
    {
        // super_admin on the legacy column: isAdmin() checks BACKOFFICE_ROLES
        // there first, and the `permission:` middleware follows from it.
        return User::factory()->create(['role' => 'super_admin']);
    }

    /** @param  array<string, mixed>  $companyAttrs */
    private function contractor(array $companyAttrs = []): User
    {
        $user = User::factory()->create([
            'is_contractor' => true,
            'contractor_status' => User::CONTRACTOR_STATUS_PENDING,
            'email_verified_at' => now(),
        ]);

        Company::create(array_merge([
            'owner_id' => $user->id,
            'name' => 'Southern Removal',
            'is_active' => false,
            'is_admin' => false,
        ], $companyAttrs));

        return $user;
    }
}
