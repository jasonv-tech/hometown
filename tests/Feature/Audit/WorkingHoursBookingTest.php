<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\ProviderAvailability;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Support\Timezone;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Override;
use Tests\TestCase;

/**
 * What the assistant does not OFFER it does not ACCEPT either: a Saturday 9 AM outside the pro's hours is refused
 * before the booking, not after it fails on the server. More in docs/internal/audit/WorkingHoursBookingTest.md.
 */
final class WorkingHoursBookingTest extends TestCase
{
    use RefreshDatabase;

    private AvailabilityService $availability;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->availability = resolve(AvailabilityService::class);
    }

    #[Override]
    protected function tearDown(): void
    {
        Date::setTestNow();
        parent::tearDown();
    }

    public function test_a_day_the_contractor_does_not_work_is_a_conflict(): void
    {
        $company = $this->company(work: [1, 2, 3, 4, 5]);
        $start = $this->saturday();

        // Before: no other appointment sits there, so this returned false and
        // the booking went through to a generic server error.
        $this->assertTrue(
            $this->availability->hasConflict($company->id, $start, $start->copy()->addHour()),
            'Saturday must read as unavailable for a Mon-Fri contractor',
        );
    }

    public function test_a_contractor_who_works_saturdays_can_be_booked_on_one(): void
    {
        $company = $this->company(work: [1, 2, 3, 4, 5, 6]);
        $start = $this->saturday();

        $this->assertFalse(
            $this->availability->hasConflict($company->id, $start, $start->copy()->addHour()),
            'the weekend skip was hardcoded, so opting into Saturdays did nothing',
        );
    }

    public function test_a_contractor_who_works_saturdays_is_offered_saturdays(): void
    {
        $company = $this->company(work: [6]);
        Date::setTestNow(Date::parse('2026-08-18 07:00', Timezone::BUSINESS));

        $slots = $this->availability->nextAvailableSlots($company->id, 60, 3);

        $this->assertNotEmpty($slots, 'a Saturday-only contractor was offered nothing at all');
        foreach ($slots as $slot) {
            $this->assertSame(
                6,
                Date::parse(Typed::stringOrNull(data_get($slot, 'start')))->setTimezone(Timezone::BUSINESS)->dayOfWeekIso,
                'every offered slot should land on the one day they work',
            );
        }
    }

    public function test_outside_the_working_window_is_a_conflict_even_on_a_work_day(): void
    {
        $company = $this->company(windows: [['start' => '08:00', 'end' => '18:00']]);
        $start = $this->tuesday('03:00');

        $this->assertTrue(
            $this->availability->hasConflict($company->id, $start, $start->copy()->addHour()),
            '3am on a Tuesday is not free just because nothing is booked there',
        );
    }

    public function test_a_job_moved_to_run_past_closing_is_not_a_conflict(): void
    {
        $company = $this->company(windows: [['start' => '08:00', 'end' => '18:00']]);
        $start = $this->tuesday('17:30');

        // The calendar check looks only at the START: a contractor who moves a job to 17:30 knows they will finish at
        // 19:30. What the assistant offers a customer, and books for one, must be done by closing
        // (AvailabilityService::jobEnds()).
        $this->assertFalse(
            $this->availability->hasConflict($company->id, $start, $start->copy()->addHours(2)),
        );
    }

    public function test_a_long_job_on_a_split_day_is_still_bookable(): void
    {
        // The trap in requiring the job to fit inside one window: a lunch break means no window is four hours wide, so
        // every longer job would be refused at every time, the contractor becomes unbookable and the assistant loops on
        // a failed booking, the exact failure this guard exists to stop.
        $company = $this->company(windows: [
            ['start' => '08:00', 'end' => '12:00'],
            ['start' => '13:00', 'end' => '17:00'],
        ]);
        $start = $this->tuesday('09:00');

        $this->assertFalse(
            $this->availability->hasConflict($company->id, $start, $start->copy()->addHours(5)),
        );
    }

    public function test_the_gap_between_two_windows_is_not_bookable(): void
    {
        $company = $this->company(windows: [
            ['start' => '08:00', 'end' => '12:00'],
            ['start' => '13:00', 'end' => '17:00'],
        ]);
        $start = $this->tuesday('12:15');

        $this->assertTrue(
            $this->availability->hasConflict($company->id, $start, $start->copy()->addHour()),
            'starting inside the lunch break is still a no',
        );
    }

    public function test_a_contractor_booking_their_own_saturday_is_allowed(): void
    {
        // The owner prompt promises to book "any future time they ask for,
        // today included". Their own Saturday is their business.
        $company = $this->company(work: [1, 2, 3, 4, 5]);
        $start = $this->saturday();

        $this->assertFalse(
            $this->availability->hasConflict(
                $company->id, $start, $start->copy()->addHour(), respectWorkingHours: false,
            ),
        );
    }

    public function test_an_admin_company_is_judged_by_the_same_hours_it_is_offered(): void
    {
        // dailySlots() ignores a stored schedule for admin companies and uses
        // the default day. Reading the row here instead would offer 08:00 and
        // then refuse 08:00.
        $owner = User::factory()->create();
        $company = Company::create(['owner_id' => $owner->id, 'name' => 'Admin Co', 'is_active' => true, 'is_admin' => true]);
        ProviderAvailability::create([
            'company_id' => $company->id,
            'date' => null,
            'slots' => [['start' => '09:00', 'end' => '15:00']],
            'work_days' => [1, 2, 3, 4, 5],
            'vacation_days' => [],
            'busy_slots' => [],
            'is_active' => true,
            'is_generated' => true,
        ]);

        $offered = $this->availability->dailySlots($company->id, $this->tuesday()->startOfDay(), 60);
        $this->assertNotEmpty($offered);

        foreach ($offered as $slot) {
            $start = Date::parse($slot['start']);
            $this->assertFalse(
                $this->availability->hasConflict($company->id, $start, $start->copy()->addHour()),
                'every offered slot must be bookable: '.Typed::string(data_get($slot, 'time_label')),
            );
        }
    }

    public function test_every_offered_slot_is_bookable_for_an_ordinary_contractor(): void
    {
        // The invariant: what is shown and what is accepted cannot disagree.
        $company = $this->company(windows: [['start' => '08:00', 'end' => '18:00']]);

        $offered = $this->availability->dailySlots($company->id, $this->tuesday()->startOfDay(), 60);
        $this->assertNotEmpty($offered);

        foreach ($offered as $slot) {
            $start = Date::parse($slot['start']);
            $this->assertFalse(
                $this->availability->hasConflict($company->id, $start, $start->copy()->addHour()),
                'offered but not bookable: '.Typed::string(data_get($slot, 'time_label')),
            );
        }
    }

    public function test_a_normal_time_on_a_work_day_is_still_bookable(): void
    {
        $company = $this->company();
        $start = $this->tuesday('09:00');

        $this->assertFalse(
            $this->availability->hasConflict($company->id, $start, $start->copy()->addHour()),
            'the guard must not make ordinary bookings impossible',
        );
    }

    public function test_a_vacation_day_is_a_conflict(): void
    {
        $owner = User::factory()->create();
        $company = Company::create(['owner_id' => $owner->id, 'name' => 'Co '.$owner->id, 'is_active' => true, 'is_admin' => false]);
        ProviderAvailability::create([
            'company_id' => $company->id,
            'date' => null,
            'slots' => [['start' => '08:00', 'end' => '18:00']],
            'work_days' => [1, 2, 3, 4, 5],
            'vacation_days' => ['2026-08-18'],
            'busy_slots' => [],
            'is_active' => true,
            'is_generated' => true,
        ]);

        $start = $this->tuesday('09:00');

        $this->assertTrue($this->availability->hasConflict($company->id, $start, $start->copy()->addHour()));
    }

    public function test_a_contractor_who_never_set_hours_stays_bookable_on_weekdays(): void
    {
        $owner = User::factory()->create();
        $company = Company::create(['owner_id' => $owner->id, 'name' => 'Co '.$owner->id, 'is_active' => true, 'is_admin' => false]);

        // No ProviderAvailability row at all. Locking these people out would
        // silently kill every booking for anyone who skipped onboarding.
        $start = $this->tuesday('09:00');

        $this->assertFalse($this->availability->hasConflict($company->id, $start, $start->copy()->addHour()));
        $this->assertTrue($this->availability->hasConflict($company->id, $this->saturday(), $this->saturday()->addHour()));
    }

    public function test_an_unknown_company_is_left_alone(): void
    {
        // hasConflict is called with a null company from a few paths; it must
        // not start rejecting everything.
        $start = $this->saturday();

        $this->assertFalse($this->availability->hasConflict(null, $start, $start->copy()->addHour()));
    }

    public function test_a_job_of_odd_length_is_offered_on_the_hour_or_the_half_hour(): void
    {
        // A two-person move, 3h09m on site (23-sep test run): offered at
        // 8:00, 11:09 AM and 2:18 PM.
        $company = $this->company();

        $slots = $this->availability->dailySlots($company->id, $this->tuesday('00:00'), 189);

        $this->assertNotEmpty($slots);
        foreach ($slots as $slot) {
            $start = Date::parse($slot['start'])->setTimezone(Timezone::BUSINESS);
            $this->assertContains($start->minute, [0, 30], Typed::string(data_get($slot, 'time_label')));
            // Still as long as the job.
            $this->assertSame(189, (int) $start->diffInMinutes(Date::parse(Typed::stringOrNull(data_get($slot, 'end')))));
        }

        // 3:00 PM would end at 6:09 PM, after the day closes at 6:00.
        $this->assertSame(['8:00 AM', '11:30 AM'], array_map(
            static fn (array $s): string => Date::parse(Typed::stringOrNull(data_get($s, 'start')))->setTimezone(Timezone::BUSINESS)->format('g:i A'),
            $slots,
        ));
    }

    public function test_a_job_is_only_offered_when_it_ends_before_the_day_closes(): void
    {
        $company = $this->company();

        $slots = $this->availability->dailySlots($company->id, $this->tuesday('00:00'), 480);

        // Starts step by the job's length: a full day fits once, at 8:00.
        $this->assertSame(['8:00 AM'], array_map(
            static fn (array $s): string => Date::parse(Typed::stringOrNull(data_get($s, 'start')))->setTimezone(Timezone::BUSINESS)->format('g:i A'),
            $slots,
        ));
        // A job longer than the window still starts when the day opens.
        $this->assertSame('8:00 AM', Date::parse(Typed::stringOrNull(data_get($this->availability->dailySlots($company->id, $this->tuesday('00:00'), 900), '0.start')))->setTimezone(Timezone::BUSINESS)->format('g:i A'));
    }

    public function test_a_long_job_does_not_start_after_the_lunch_break(): void
    {
        $company = $this->company(windows: [['start' => '08:00', 'end' => '12:00'], ['start' => '13:00', 'end' => '17:00']]);
        $starts = fn (int $minutes): array => array_map(
            static fn (array $s): string => Date::parse($s['start'])->setTimezone(Timezone::BUSINESS)->format('g:i A'),
            $this->availability->dailySlots($company->id, $this->tuesday('00:00'), $minutes),
        );

        $this->assertSame(['8:00 AM'], $starts(480));
        $this->assertSame(['8:00 AM'], $starts(900));
        $this->assertSame(['8:00 AM', '1:00 PM'], $starts(240));
    }

    public function test_a_job_over_the_lunch_break_holds_the_hours_it_works(): void
    {
        $company = $this->company(windows: [['start' => '08:00', 'end' => '12:00'], ['start' => '13:00', 'end' => '17:00']]);

        $slot = $this->availability->dailySlots($company->id, $this->tuesday('00:00'), 480)[0] ?? null;
        $this->assertSame('5:00 PM', Date::parse(Typed::stringOrNull(data_get($slot, 'end')))->setTimezone(Timezone::BUSINESS)->format('g:i A'));

        Appointment::create([
            'user_id' => $company->owner_id,
            'company_id' => $company->id,
            'status' => 'scheduled',
            'scheduled_at' => $this->tuesday('08:00')->utc(),
            'time_estimate_minutes' => 480,
        ]);
        $this->assertTrue($this->availability->hasConflict($company->id, $this->tuesday('16:00'), $this->tuesday('17:00')), 'an hour the eight-hour job still works was free');
    }

    public function test_a_busy_calendar_reads_the_working_hours_once(): void
    {
        // Code review, 25-sep: the hours were read again for every booked job, on every candidate slot.
        $company = $this->company();
        foreach (['08:00', '10:00', '12:00', '14:00', '16:00'] as $at) {
            Appointment::create([
                'user_id' => $company->owner_id,
                'company_id' => $company->id,
                'status' => 'scheduled',
                'scheduled_at' => $this->tuesday($at)->utc(),
                'time_estimate_minutes' => 60,
            ]);
        }

        DB::enableQueryLog();
        $this->availability->nextAvailableSlots($company->id, 60, 3, $this->tuesday('00:00'));
        $reads = collect(DB::getQueryLog())->filter(static fn (array $q): bool => str_contains($q['query'], '"is_generated" = ?'));

        $this->assertCount(1, $reads, $reads->count().' reads of the working hours for one search');
    }

    public function test_overlapping_windows_are_one_stretch_of_work(): void
    {
        $company = $this->company(windows: [['start' => '08:00', 'end' => '12:00'], ['start' => '10:00', 'end' => '14:00']]);
        $windows = $this->availability->windowsFor($company->id, $this->tuesday('00:00'));

        $this->assertCount(1, $windows);
        $this->assertSame('2:00 PM', $this->availability->jobEnds($windows, $this->tuesday('08:00'), 360)?->format('g:i A'));
    }

    /**
     * @param  int[]  $work
     * @param  list<array{start: string, end: string}>  $windows
     */
    private function company(array $work = [1, 2, 3, 4, 5], array $windows = [['start' => '08:00', 'end' => '18:00']]): Company
    {
        $owner = User::factory()->create();
        $company = Company::create(['owner_id' => $owner->id, 'name' => 'Co '.$owner->id, 'is_active' => true, 'is_admin' => false]);

        ProviderAvailability::create([
            'company_id' => $company->id,
            'date' => null,
            'slots' => $windows,
            'work_days' => $work,
            'vacation_days' => [],
            'busy_slots' => [],
            'is_active' => true,
            'is_generated' => true,
        ]);

        return $company;
    }

    /** Saturday in the business timezone. */
    private function saturday(string $time = '09:00'): Carbon
    {
        return Date::parse('2026-08-22 '.$time, Timezone::BUSINESS);
    }

    private function tuesday(string $time = '09:00'): Carbon
    {
        return Date::parse('2026-08-18 '.$time, Timezone::BUSINESS);
    }
}
