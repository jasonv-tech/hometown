<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\User;
use App\Models\UsLocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * The panel showed a bare "39507" under "Home · Default" for a job with no street, and "Service area: 39531" on a pro's
 * page. A ZIP reads as a place: its town when the table knows it, "ZIP 39507" when it does not, and the job says its
 * street is still missing.
 */
final class AZipReadsAsAPlaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_job_with_only_a_zip_names_the_place_and_says_the_street_is_missing(): void
    {
        UsLocation::create(['city' => 'Biloxi', 'state_name' => 'Mississippi', 'state_abbr' => 'MS', 'zipcode' => '39531', 'latitude' => 30.39, 'longitude' => -88.93]);
        $company = Company::create(['owner_id' => User::factory()->create()->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $job = fn (string $address): Appointment => Appointment::create([
            'company_id' => $company->id, 'user_id' => User::factory()->create()->id, 'status' => 'scheduled',
            'service_title' => 'Gate repair', 'service_address' => $address, 'scheduled_at' => now()->addDays(3),
        ]);

        $known = $job('39531');
        $unknown = $job('39507');
        $street = $job('12 Pine St, Biloxi, MS 39531');

        $this->actingAs($this->admin())->get("/dashboard/v2/appointments/{$known->id}")
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('area', 'Biloxi, MS 39531'));
        $this->actingAs($this->admin())->get("/dashboard/v2/appointments/{$unknown->id}")
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('area', 'ZIP 39507'));
        $this->actingAs($this->admin())->get("/dashboard/v2/appointments/{$street->id}")
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('area', null));
    }

    public function test_a_pros_service_area_is_a_town_or_a_zip_and_nothing_without_one(): void
    {
        UsLocation::create(['city' => 'Biloxi', 'state_name' => 'Mississippi', 'state_abbr' => 'MS', 'zipcode' => '39531', 'latitude' => 30.39, 'longitude' => -88.93]);
        $pro = function (?string $zip): User {
            $user = User::factory()->create(['is_contractor' => true, 'is_active' => true]);
            Company::create(['owner_id' => $user->id, 'name' => 'Gulf Coast Gates', 'is_active' => true, 'zipcode' => $zip]);

            return $user;
        };

        foreach ([['39531', 'Biloxi, MS 39531'], ['39507', 'ZIP 39507'], [null, null]] as [$zip, $said]) {
            $this->actingAs($this->admin())->get('/dashboard/v2/contractors/'.$pro($zip)->id)
                ->assertOk()
                ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('service_area', $said));
        }
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'super_admin']);
    }
}
