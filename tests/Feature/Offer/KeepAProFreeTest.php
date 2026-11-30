<?php

declare(strict_types=1);

namespace Tests\Feature\Offer;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\TestCase;

/**
 * "A way to keep specific people on free access" after December 1: an admin
 * extends one pro from the contractor page, which also takes them off the
 * emails about the end of the free period.
 */
final class KeepAProFreeTest extends TestCase
{
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.free_until' => '2026-12-01']);
        $this->travelTo('2026-10-05 12:00:00');
    }

    public function test_an_admin_keeps_a_pro_free_for_three_months_past_the_end(): void
    {
        $pro = $this->pro();

        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->post("/dashboard/v2/contractors/{$pro->id}/keep-free", ['months' => 3])
            ->assertRedirect();

        $this->assertSame('2027-03-01', $pro->refresh()->app_tier2_free_until?->toDateString());
        $this->travelTo('2027-02-15 12:00:00');
        $this->assertTrue($pro->refresh()->hasTier2());
    }

    public function test_the_page_says_what_they_have_and_the_extension_can_be_removed(): void
    {
        $pro = $this->pro();
        $admin = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($admin)->post("/dashboard/v2/contractors/{$pro->id}/keep-free", ['months' => 1]);

        $this->actingAs($admin)->get("/dashboard/v2/contractors/{$pro->id}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('plan.kept_free_until', '2027-01-01')->where('plan.paying', null));

        $this->actingAs($admin)->delete("/dashboard/v2/contractors/{$pro->id}/keep-free")->assertRedirect();
        $this->assertNull($pro->refresh()->app_tier2_free_until);
    }

    public function test_only_the_choices_on_the_page_are_accepted(): void
    {
        $pro = $this->pro();

        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->post("/dashboard/v2/contractors/{$pro->id}/keep-free", ['months' => 120])
            ->assertSessionHasErrors('months');

        $this->assertNull($pro->refresh()->app_tier2_free_until);
    }

    public function test_a_pro_cannot_keep_themselves_free(): void
    {
        $pro = $this->pro();

        // Sent to the admin sign-in, a route that exists, not a missing `login` route and a 500.
        $this->actingAs($pro)->post("/dashboard/v2/contractors/{$pro->id}/keep-free", ['months' => 12])
            ->assertRedirect('/admin/login');

        $this->assertNull($pro->refresh()->app_tier2_free_until);
    }

    private function pro(): User
    {
        return User::factory()->create(['is_contractor' => true, 'is_active' => true, 'app_tier2_free_until' => null]);
    }
}
