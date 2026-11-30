<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Company;
use App\Models\ProviderAvailability;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * A pro's day off went out as midnight UTC, which the panel in Mississippi
 * showed as the day before.
 */
final class TheAvailabilityPageShowsTheDayItIsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_single_day_goes_out_as_a_plain_date(): void
    {
        $company = Company::create(['owner_id' => User::factory()->create()->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        ProviderAvailability::create([
            'company_id' => $company->id, 'date' => '2026-09-30', 'is_active' => true, 'is_generated' => true,
            'slots' => [['start' => '08:00', 'end' => '12:00']],
        ]);

        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->get("/dashboard/v2/contractor-availability?company_id={$company->id}")
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->where('selected_company_id', $company->id)
                ->where('records.0.date', '2026-09-30')
                ->where('records.0.slots.0.start', '08:00'));
    }
}
