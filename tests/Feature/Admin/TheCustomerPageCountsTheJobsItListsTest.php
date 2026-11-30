<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * The panel's customer page said "Appointments 0" above a list with the
 * customer's job in it: the count read CRM records, and a job booked by Homie
 * has none.
 */
final class TheCustomerPageCountsTheJobsItListsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_count_and_the_list_are_the_same_jobs(): void
    {
        $customer = User::factory()->create();
        $company = Company::create(['owner_id' => User::factory()->create()->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        Appointment::create([
            'company_id' => $company->id, 'user_id' => $customer->id, 'status' => 'scheduled',
            'scheduled_at' => now()->addDay(), 'service_title' => 'Privacy fence replacement', 'price' => 714,
        ]);

        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->get("/dashboard/v2/customers/{$customer->id}")
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->where('aggregate.total_appointments', 1)
                ->has('appointments', 1));
    }
}
