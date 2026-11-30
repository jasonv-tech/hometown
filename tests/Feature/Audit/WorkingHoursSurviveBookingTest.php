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
use Override;
use Tests\TestCase;

/** Booking a morning hour erased a split shift's afternoon; a booking now only adds a busy entry, one per job. */
final class WorkingHoursSurviveBookingTest extends TestCase
{
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        // A Wednesday morning in Chicago puts 08:00 local at 13:00 UTC, the hour the old parse confused.
        $this->travelTo(Date::parse('2026-09-02 09:00:00', Timezone::BUSINESS));
    }

    public function test_taking_a_morning_job_does_not_delete_the_afternoon(): void
    {
        [$company, $row] = $this->splitShift();
        $morning = $this->weekdayAt('08:00');
        $afternoon = $morning->copy()->setTimeFromTimeString('14:00');
        $hours = resolve(AvailabilityService::class);
        $this->assertTrue($hours->isWithinWorkingHours($company->id, $afternoon), 'the afternoon is workable before the booking');

        $row->markAsBusy($morning->toIso8601String(), 60);

        $slots = $row->refresh()->slots;
        $this->assertCount(2, is_array($slots) ? $slots : [], 'booking an hour deleted a declared window');
        $this->assertTrue($hours->isWithinWorkingHours($company->id, $afternoon), 'the pro lost their afternoon by taking a morning job');
    }

    public function test_the_hour_is_still_marked_busy(): void
    {
        [, $row] = $this->splitShift();
        $at = $this->weekdayAt('08:00');

        $row->markAsBusy($at->toIso8601String(), 90);

        $busy = $this->busy($row);
        $this->assertCount(1, $busy);
        $this->assertSame('appointment', $busy[0]['reason'] ?? null);
        $this->assertSame([$at->getTimestamp(), $at->copy()->addMinutes(90)->getTimestamp()], [Date::parse($this->text($busy[0]['start'] ?? null))->getTimestamp(), Date::parse($this->text($busy[0]['end'] ?? null))->getTimestamp()]);
    }

    public function test_releasing_one_of_two_jobs_at_the_same_hour_keeps_the_other(): void
    {
        [, $row] = $this->splitShift();
        $at = $this->weekdayAt('09:00')->toIso8601String();
        $row->markAsBusy($at, 60, appointmentId: 101);
        $row->refresh()->markAsBusy($at, 60, appointmentId: 202);
        $this->assertCount(2, $this->busy($row), 'two jobs, two reservations');

        $row->releaseBusySlot($at, appointmentId: 101);

        $left = $this->busy($row);
        $this->assertCount(1, $left, "releasing one job gave away the other job's hour");
        $this->assertSame(202, $left[0]['appointment_id'] ?? null);
    }

    public function test_the_same_job_reserving_twice_still_only_counts_once(): void
    {
        [, $row] = $this->splitShift();
        $at = $this->weekdayAt('09:00')->toIso8601String();

        $row->markAsBusy($at, 60, appointmentId: 101);
        $row->refresh()->markAsBusy($at, 60, appointmentId: 101);

        $this->assertCount(1, $this->busy($row));
    }

    public function test_an_older_entry_with_no_appointment_id_can_still_be_released(): void
    {
        [, $row] = $this->splitShift();
        $at = $this->weekdayAt('09:00');
        $row->forceFill(['busy_slots' => [['start' => $at->toIso8601String(), 'end' => $at->copy()->addHour()->toIso8601String(), 'reason' => 'appointment']]])->save();

        $row->releaseBusySlot($at->toIso8601String(), appointmentId: 101);

        $this->assertCount(0, $this->busy($row));
    }

    public function test_a_block_the_pro_wrote_is_never_released(): void
    {
        [, $row] = $this->splitShift();
        $at = $this->weekdayAt('09:00');
        $row->forceFill(['busy_slots' => [['start' => $at->toIso8601String(), 'end' => $at->copy()->addHour()->toIso8601String(), 'reason' => 'dentist']]])->save();

        $row->releaseBusySlot($at->toIso8601String(), appointmentId: 101);

        $this->assertCount(1, $this->busy($row));
    }

    /** @return array{Company, ProviderAvailability} a pro working 08:00 to 12:00 and 13:00 to 17:00 */
    private function splitShift(): array
    {
        $owner = User::query()->create([
            'first_name' => 'Split', 'last_name' => 'Shift', 'email' => 'split-'.uniqid().'@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true,
        ]);
        $company = Company::query()->create(['owner_id' => $owner->id, 'name' => 'Split Shift Co', 'is_active' => true]);
        $row = ProviderAvailability::query()->create([
            'company_id' => $company->id, 'date' => null,
            'slots' => [['start' => '08:00', 'end' => '12:00'], ['start' => '13:00', 'end' => '17:00']],
            'work_days' => [1, 2, 3, 4, 5], 'vacation_days' => [], 'busy_slots' => [], 'is_active' => true, 'is_generated' => true,
        ]);

        return [$company, $row];
    }

    /** The next weekday at a local time. */
    private function weekdayAt(string $time): Carbon
    {
        $at = Date::now(Timezone::BUSINESS)->setTimeFromTimeString($time);
        while ($at->isWeekend()) {
            $at->addDay();
        }

        return $at;
    }

    /** @return list<array<array-key, mixed>> the busy entries on the row, as stored */
    private function busy(ProviderAvailability $row): array
    {
        $slots = $row->refresh()->busy_slots;

        return array_values(array_filter(is_array($slots) ? $slots : [], is_array(...)));
    }

    private function text(mixed $value): string
    {
        $this->assertIsString($value);

        return $value;
    }
}
