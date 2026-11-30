<?php

declare(strict_types=1);

namespace Tests\Feature\Audit\Concerns;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\ProviderAvailability;
use App\Models\User;
use App\Notifications\AppointmentNotifier;
use App\Support\Timezone;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Testing\TestResponse;
use Mockery;
use Symfony\Component\HttpFoundation\Response;

/** Pros with Monday to Friday calendars, their jobs, and the call that moves one. */
trait ReschedulesJobs
{
    private int $people = 0;

    protected function setUpReschedules(): void
    {
        // slot() reads the clock, so a run that straddles midnight would name two different Tuesdays.
        $this->travelTo(Date::parse('2026-09-01 09:00:00', Timezone::BUSINESS));
        $this->instance(AppointmentNotifier::class, Mockery::mock(AppointmentNotifier::class)->shouldIgnoreMissing());
    }

    protected function person(): User
    {
        $this->people++;

        return User::query()->create([
            'first_name' => 'Pro', 'last_name' => (string) $this->people, 'email' => 'pro'.$this->people.'@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true,
        ]);
    }

    /** A company open Monday to Friday, 08:00 to 18:00, so only a real overlap can refuse a slot. */
    protected function company(User $owner, bool $withHours = true): Company
    {
        $company = Company::query()->create(['owner_id' => $owner->id, 'name' => 'Co '.$owner->id, 'is_active' => true]);
        if ($withHours) {
            $this->hours($company);
        }

        return $company;
    }

    protected function hours(Company $company, ?string $date = null): ProviderAvailability
    {
        return ProviderAvailability::query()->create([
            'company_id' => $company->id, 'date' => $date, 'slots' => [['start' => '08:00', 'end' => '18:00']],
            'work_days' => [1, 2, 3, 4, 5], 'vacation_days' => [], 'busy_slots' => [], 'is_active' => true, 'is_generated' => true,
        ]);
    }

    /** The company's weekly hours, the row every date without one of its own falls back to. */
    protected function weeklyHours(Company $company): ProviderAvailability
    {
        return ProviderAvailability::query()->where('company_id', $company->id)->whereNull('date')->firstOrFail();
    }

    /** A Tuesday at least two weeks out, in the business time zone. */
    protected function slot(string $time = '10:00', int $addWeeks = 2): Carbon
    {
        return Date::now(Timezone::BUSINESS)->addWeeks($addWeeks)->next(CarbonInterface::TUESDAY)->setTimeFromTimeString($time);
    }

    protected function job(Company $company, User $owner, CarbonInterface $at, string $status = 'scheduled', int $minutes = 60): Appointment
    {
        return Appointment::query()->create([
            'company_id' => $company->id, 'user_id' => $owner->id, 'status' => $status, 'scheduled_at' => $at,
            'time_estimate_minutes' => $minutes, 'service_title' => 'Job at '.$at->format('H:i'),
        ]);
    }

    /** @return TestResponse<Response> */
    protected function move(User $actor, Appointment $job, CarbonInterface $to): TestResponse
    {
        return $this->actingAs($actor)->postJson("/api/appointments/{$job->id}/reschedule", ['starts_at' => $to->toIso8601String()]);
    }

    /** @return list<string> the start of every busy slot on the row, as ISO 8601 */
    protected function busyStarts(ProviderAvailability $row): array
    {
        $slots = $row->refresh()->busy_slots;
        $starts = [];
        foreach (is_array($slots) ? $slots : [] as $slot) {
            $start = is_array($slot) ? ($slot['start'] ?? null) : $slot;
            if (is_string($start)) {
                $starts[] = Date::parse($start)->toIso8601String();
            }
        }

        return $starts;
    }
}
