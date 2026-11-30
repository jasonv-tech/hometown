<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\Company;
use App\Models\ProviderAvailability;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Looking at your schedule must not delete it. ProviderAvailability::ensureGlobal() is updateOrCreate() with ['slots'
 * => [], 'busy_slots' => []] as the update values, and updateOrCreate applies those whether it creates a row or finds
 * one. More in docs/internal/audit/ReadingYourHoursKeepsThemTest.md.
 */
final class ReadingYourHoursKeepsThemTest extends TestCase
{
    use RefreshDatabase;

    public function test_ensuring_the_row_exists_does_not_empty_the_one_that_does(): void
    {
        [, $company, $row] = $this->contractorWithHours();

        ProviderAvailability::ensureGlobal(Typed::int($company->id));

        $fresh = $this->reloaded($row);
        $this->assertCount(2, $fresh->slots ?? [], 'the declared working hours were erased');
        $this->assertCount(1, $fresh->busy_slots ?? [], 'and every booked hour was handed back');
    }

    public function test_reading_the_screen_leaves_the_schedule_alone(): void
    {
        [$user, , $row] = $this->contractorWithHours();

        $this->actingAs($user)
            ->getJson('/api/contractor/availability')
            ->assertOk()
            ->assertJsonCount(2, 'availability.slots');

        $this->assertCount(2, $row->refresh()->slots);
        $this->assertCount(1, $row->refresh()->busy_slots ?? []);
    }

    /** The half of the name that is real: a missing row gets created. */
    public function test_a_contractor_with_no_row_still_gets_one(): void
    {
        $user = User::factory()->create(['is_contractor' => true]);
        $company = Company::create([
            'owner_id' => $user->id, 'name' => 'New Co', 'is_active' => true,
        ]);

        $row = ProviderAvailability::ensureGlobal($company->id);

        $this->assertTrue($row->exists);
        $this->assertSame([], $row->slots);
        $this->assertSame([], $row->busy_slots);
        $this->assertTrue($row->is_active);
    }

    /** And the other half: a deactivated calendar comes back on. */
    public function test_a_switched_off_calendar_is_switched_back_on(): void
    {
        [, $company, $row] = $this->contractorWithHours();
        $row->forceFill(['is_active' => false])->save();

        ProviderAvailability::ensureGlobal(Typed::int($company->id));

        $fresh = $row->fresh();
        $this->assertTrue($fresh?->is_active);
        $this->assertCount(2, $fresh->slots, 'reactivating is not a reason to forget the hours');
    }

    /** @return array{User, Company, ProviderAvailability} */
    private function contractorWithHours(): array
    {
        $user = User::factory()->create(['is_contractor' => true]);
        $company = Company::create([
            'owner_id' => $user->id, 'name' => 'Hours Co', 'is_active' => true,
        ]);

        $row = ProviderAvailability::create([
            'company_id' => $company->id,
            'listing_id' => null,
            'date' => null,
            'slots' => [
                ['start' => '08:00', 'end' => '12:00'],
                ['start' => '13:00', 'end' => '17:00'],
            ],
            'work_days' => [1, 2, 3, 4, 5],
            'vacation_days' => [],
            'busy_slots' => [[
                'start' => '2026-09-02T14:00:00+00:00',
                'end' => '2026-09-02T15:00:00+00:00',
                'reason' => 'appointment',
                'appointment_id' => 77,
            ]],
            'is_active' => true,
            'is_generated' => true,
        ]);

        return [$user, $company, $row];
    }
}
