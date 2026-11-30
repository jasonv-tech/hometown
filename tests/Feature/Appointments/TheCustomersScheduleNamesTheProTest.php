<?php

declare(strict_types=1);

namespace Tests\Feature\Appointments;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** The app's schedule names the business behind each job: it reads company_name from the list. */
final class TheCustomersScheduleNamesTheProTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_job_in_the_list_carries_its_business_name(): void
    {
        $customer = User::factory()->create();
        $pro = User::factory()->create(['is_contractor' => true]);
        $company = Company::query()->create(['owner_id' => $pro->id, 'name' => 'Gulf Coast Roofing', 'is_active' => true]);
        Appointment::query()->create(['user_id' => $customer->id, 'company_id' => $company->id, 'status' => 'scheduled', 'service_title' => 'Roof leak', 'scheduled_at' => now()->addDays(3)]);
        Sanctum::actingAs($customer);

        $this->getJson('/api/appointments')->assertOk()
            ->assertJsonPath('appointments.0.company_name', 'Gulf Coast Roofing')
            ->assertJsonPath('appointments.0.company.name', 'Gulf Coast Roofing');
    }
}
