<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\Company;
use App\Models\ProviderAvailability;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Support\Timezone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Tests\TestCase;

/**
 * The same moment has to find the same calendar row. availabilityRowFor() picks a row by $at->toDateString(), and
 * toDateString() answers in whatever timezone the Carbon it was handed happens to carry. More in
 * docs/internal/audit/AvailabilityRowTimezoneTest.md.
 */
final class AvailabilityRowTimezoneTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_evening_hour_resolves_to_one_row_from_either_timezone(): void
    {
        // 19:00 in Chicago is midnight the next day in UTC.
        $local = Date::parse('2026-09-02 19:00:00', Timezone::BUSINESS);
        $utc = $local->copy()->utc();

        $this->assertSame('2026-09-03', $utc->toDateString(), 'the premise of this test');

        $company = $this->companyWithADateRow($local);
        $service = resolve(AvailabilityService::class);

        $reserving = $service->availabilityRowFor($company->id, $local);
        $releasing = $service->availabilityRowFor($company->id, $utc);

        $this->assertInstanceOf(ProviderAvailability::class, $reserving);
        $this->assertInstanceOf(ProviderAvailability::class, $releasing);
        $this->assertSame(
            $reserving->id,
            $releasing->id,
            'reserving and releasing the same hour landed on different rows, so '
            .'the hour is held on one and freed from the other',
        );
    }

    /**
     * And it must be the contractor's day, not the server's. Picking the UTC
     * date would resolve a 19:00 Chicago booking against a row the contractor
     * created for the following day.
     */
    public function test_the_row_is_the_one_for_the_day_the_contractor_is_living(): void
    {
        $local = Date::parse('2026-09-02 19:00:00', Timezone::BUSINESS);
        $company = $this->companyWithADateRow($local);

        $row = resolve(AvailabilityService::class)
            ->availabilityRowFor($company->id, $local->copy()->utc());

        $this->assertSame(
            '2026-09-02',
            $row?->date?->toDateString(),
            'a Wednesday evening job was filed under Thursday',
        );
    }

    /**
     * The ordinary case has to keep working: a company with only the
     * company-wide row still gets it, whatever the hour.
     */
    public function test_a_company_with_only_a_global_row_still_finds_it(): void
    {
        $local = Date::parse('2026-09-02 19:00:00', Timezone::BUSINESS);

        $owner = User::create([
            'first_name' => 'Global', 'last_name' => 'Only',
            'email' => 'global-'.uniqid().'@example.test',
            'password' => bcrypt('password'), 'is_active' => true,
        ]);
        $company = Company::create([
            'owner_id' => $owner->id, 'name' => 'Global Co', 'is_active' => true,
        ]);
        $row = ProviderAvailability::create([
            'company_id' => $company->id, 'date' => null,
            'slots' => [['start' => '08:00', 'end' => '21:00']],
            'work_days' => [1, 2, 3, 4, 5], 'vacation_days' => [], 'busy_slots' => [],
            'is_active' => true, 'is_generated' => true,
        ]);

        $service = resolve(AvailabilityService::class);

        $this->assertSame($row->id, $service->availabilityRowFor($company->id, $local)?->id);
        $this->assertSame($row->id, $service->availabilityRowFor($company->id, $local->copy()->utc())?->id);
    }

    private function companyWithADateRow(Carbon $localDay): Company
    {
        $owner = User::create([
            'first_name' => 'Evening', 'last_name' => 'Pro',
            'email' => 'evening-'.uniqid().'@example.test',
            'password' => bcrypt('password'), 'is_active' => true,
        ]);

        $company = Company::create([
            'owner_id' => $owner->id, 'name' => 'Evening Co', 'is_active' => true,
        ]);

        // The company-wide row, plus a row for that one day, which is the shape the assistant creates whenever it
        // books.
        ProviderAvailability::create([
            'company_id' => $company->id, 'date' => null,
            'slots' => [['start' => '08:00', 'end' => '21:00']],
            'work_days' => [1, 2, 3, 4, 5], 'vacation_days' => [], 'busy_slots' => [],
            'is_active' => true, 'is_generated' => true,
        ]);

        ProviderAvailability::create([
            'company_id' => $company->id,
            'date' => $localDay->toDateString(),
            'slots' => [], 'work_days' => [1, 2, 3, 4, 5],
            'vacation_days' => [], 'busy_slots' => [],
            'is_active' => true, 'is_generated' => true,
        ]);

        return $company;
    }
}
