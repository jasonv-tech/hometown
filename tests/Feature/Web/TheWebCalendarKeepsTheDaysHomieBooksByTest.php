<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\Company;
use App\Models\ProviderAvailability;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Support\Timezone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Override;
use Tests\TestCase;

/** The web calendar counts Sunday as 7, as Homie does, and saving the hours keeps the days off and blocked times. */
final class TheWebCalendarKeepsTheDaysHomieBooksByTest extends TestCase
{
    use RefreshDatabase;

    private User $pro;

    private Company $company;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->pro = User::factory()->create(['is_contractor' => true, 'active_profile' => 'contractor']);
        $this->company = Company::create(['owner_id' => $this->pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
    }

    public function test_a_sunday_saved_on_the_web_is_a_day_homie_books(): void
    {
        $this->actingAs($this->pro)->postJson('/portal/contractor/calendar/global', [
            'work_days' => [1, 2, 3, 4, 5, 7],
            'slots' => [['start' => '08:00', 'end' => '17:00']],
        ])->assertOk();

        $sunday = Date::parse('2026-10-04 12:00', Timezone::BUSINESS);
        $saturday = Date::parse('2026-10-03 12:00', Timezone::BUSINESS);
        $this->assertNotSame([], resolve(AvailabilityService::class)->windowsFor($this->company->id, $sunday));
        $this->assertSame([], resolve(AvailabilityService::class)->windowsFor($this->company->id, $saturday));

        // The browser's own count is not a day here.
        $this->actingAs($this->pro)->postJson('/portal/contractor/calendar/global', ['work_days' => [0], 'slots' => []])
            ->assertStatus(422);
    }

    public function test_saving_the_hours_keeps_the_days_off_and_the_blocked_times(): void
    {
        ProviderAvailability::create([
            'company_id' => $this->company->id, 'date' => null, 'is_generated' => true, 'is_active' => true,
            'work_days' => [1, 2, 3, 4, 5], 'slots' => [['start' => '08:00', 'end' => '18:00']],
            'vacation_days' => ['2026-10-06'], 'busy_slots' => [['start' => '2026-10-07 09:00', 'end' => '2026-10-07 11:00', 'reason' => 'Dentist']],
        ]);

        $this->actingAs($this->pro)->postJson('/portal/contractor/calendar/global', [
            'work_days' => [1, 2, 3, 4],
            'slots' => [['start' => '09:00', 'end' => '16:00']],
        ])->assertOk();

        $row = ProviderAvailability::where('company_id', $this->company->id)->whereNull('date')->sole();
        $this->assertSame([1, 2, 3, 4], $row->work_days);
        $this->assertSame(['2026-10-06'], $row->vacation_days);
        $this->assertSame([['start' => '2026-10-07 09:00', 'end' => '2026-10-07 11:00', 'reason' => 'Dentist']], $row->busy_slots);
        $this->assertSame([], resolve(AvailabilityService::class)->windowsFor($this->company->id, Date::parse('2026-10-06 12:00', Timezone::BUSINESS)));
    }
}
