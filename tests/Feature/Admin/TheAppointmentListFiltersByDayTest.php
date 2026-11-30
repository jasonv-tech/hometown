<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\User;
use App\Support\Timezone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * The appointments list sent its date range to the server, which never read
 * it: the page said "Sep 1 to Sep 30" over every appointment ever made.
 */
final class TheAppointmentListFiltersByDayTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_days_and_the_search_narrow_the_list(): void
    {
        $company = Company::create(['owner_id' => User::factory()->create()->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $customer = User::factory()->create(['first_name' => 'Maria', 'last_name' => 'Lopez']);
        foreach ([['2026-09-09 20:00', 'Porch light'], ['2026-09-10 21:30', 'Gate repair'], ['2026-09-11 09:00', 'Fence stain'], ['2026-09-20 09:00', 'Deck boards']] as [$at, $title]) {
            Appointment::create([
                'company_id' => $company->id, 'user_id' => $customer->id, 'status' => 'scheduled',
                'scheduled_at' => Date::parse($at, Timezone::BUSINESS)->utc(), 'service_title' => $title,
            ]);
        }

        $admin = User::factory()->create(['role' => 'super_admin']);

        // 9:30 p.m. on the 10th in Mississippi is already the 11th in UTC; it belongs to the 10th.
        // 8 p.m. on the 9th is already the 10th in UTC; it does not.
        $this->actingAs($admin)->get('/dashboard/v2/appointments?date_from=2026-09-10&date_to=2026-09-10')
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->has('appointments.data', 1)
                ->where('appointments.data.0.service_title', 'Gate repair')
                ->where('filters.date_from', '2026-09-10'));

        $this->actingAs($admin)->get('/dashboard/v2/appointments?q=stain')
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->has('appointments.data', 1)
                ->where('appointments.data.0.service_title', 'Fence stain'));
    }
}
