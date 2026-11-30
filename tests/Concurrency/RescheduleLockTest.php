<?php

declare(strict_types=1);

namespace Tests\Concurrency;

use App\Actions\Appointments\RescheduleAppointmentAction;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\ProviderAvailability;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Support\Timezone;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;

/** Two moves onto one hour wait for each other, with or without a calendar row, and a move never creates one. */
final class RescheduleLockTest extends ConcurrencyTestCase
{
    private int $people = 0;

    public function test_two_moves_onto_one_free_hour_cannot_both_win(): void
    {
        $company = $this->company(withCalendarRow: false);
        $moves = [$this->job($company, '13:00'), $this->job($company, '15:00')];
        $this->assertSame(0, ProviderAvailability::query()->where('company_id', $company->id)->count(), 'the case under test has no calendar row');

        $this->assertTrue($this->bothMove($moves, $this->slot('10:00')), 'both moves onto the same hour went through');
    }

    public function test_the_lock_is_real_for_a_company_with_a_calendar_row(): void
    {
        $company = $this->company(withCalendarRow: true);
        $moves = [$this->job($company, '13:00'), $this->job($company, '15:00')];

        $this->assertTrue($this->bothMove($moves, $this->slot('10:00')), 'nothing waited even with a calendar row: the harness measures no lock');
    }

    public function test_rescheduling_does_not_conjure_a_calendar(): void
    {
        $company = $this->company(withCalendarRow: false);

        resolve(RescheduleAppointmentAction::class)->execute($this->job($company, '13:00'), $this->slot('11:00'), asContractor: true);

        $this->assertSame(0, ProviderAvailability::query()->where('company_id', $company->id)->count(), 'a move created a calendar row, which changes search and onboarding');
        $this->assertTrue(resolve(AvailabilityService::class)->isWithinWorkingHours($company->id, $this->slot('14:00')), 'nor did it change when they work');
    }

    /** @param array{Appointment, Appointment} $moves one move on each connection at once; true when the second waited */
    private function bothMove(array $moves, Carbon $target): bool
    {
        $action = resolve(RescheduleAppointmentAction::class);
        $second = false;

        return $this->bothCannotProceed(static function () use ($action, $moves, $target, &$second): void {
            $action->execute($second ? $moves[1] : $moves[0], $target->copy(), asContractor: true);
            $second = true;
        });
    }

    private function company(bool $withCalendarRow): Company
    {
        $this->people++;
        $owner = User::query()->create([
            'first_name' => 'Pro', 'last_name' => (string) $this->people, 'email' => 'pro'.$this->people.'-'.uniqid().'@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true,
        ]);
        $company = Company::query()->create(['owner_id' => $owner->id, 'name' => 'Co '.$owner->id, 'is_active' => true]);
        if ($withCalendarRow) {
            ProviderAvailability::query()->create([
                'company_id' => $company->id, 'date' => null, 'slots' => [['start' => '08:00', 'end' => '18:00']],
                'work_days' => [1, 2, 3, 4, 5], 'vacation_days' => [], 'busy_slots' => [], 'is_active' => true, 'is_generated' => true,
            ]);
        }

        return $company;
    }

    private function slot(string $time): Carbon
    {
        return Date::now(Timezone::BUSINESS)->addWeeks(2)->next(CarbonInterface::TUESDAY)->setTimeFromTimeString($time);
    }

    private function job(Company $company, string $time): Appointment
    {
        $job = new Appointment;
        $job->forceFill([
            'company_id' => $company->id, 'user_id' => $company->owner_id, 'status' => 'scheduled',
            'scheduled_at' => $this->slot($time), 'time_estimate_minutes' => 60, 'service_title' => 'Job at '.$time,
        ])->save();

        return $job;
    }
}
