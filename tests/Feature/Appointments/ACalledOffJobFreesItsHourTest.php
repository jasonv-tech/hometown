<?php

declare(strict_types=1);

namespace Tests\Feature\Appointments;

use App\Actions\Appointments\CancelAppointmentAction;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\ProviderAvailability;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Support\Timezone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Mail;
use Override;
use Tests\TestCase;

/**
 * Eight messages tell the pro the time is open again after a cancellation, and
 * no cancellation released it: Homie and Quick Schedule kept refusing the hour.
 */
final class ACalledOffJobFreesItsHourTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private ProviderAvailability $calendar;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        Date::setTestNow(Date::parse('2026-09-28 10:00', Timezone::BUSINESS));
        Mail::fake();
        $this->company = Company::create(['owner_id' => User::factory()->create(['is_contractor' => true])->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $this->calendar = ProviderAvailability::create([
            'company_id' => $this->company->id, 'date' => null, 'slots' => [['start' => '08:00', 'end' => '18:00']],
            'work_days' => [1, 2, 3, 4, 5], 'vacation_days' => [], 'busy_slots' => [], 'is_active' => true, 'is_generated' => true,
        ]);
    }

    public function test_cancelling_gives_the_hour_back(): void
    {
        $job = $this->booked();
        $this->assertTrue($this->hourIsTaken($job));

        resolve(CancelAppointmentAction::class)->execute($job->id, User::factory()->create(['role' => 'super_admin']));

        $this->assertSame([], $this->calendar->refresh()->busy_slots);
        $this->assertFalse($this->hourIsTaken($job));
    }

    /** The open-jobs sweep and the quiet-request closer cancel by writing the status; the hour is free all the same. */
    public function test_an_hour_held_for_a_job_called_off_another_way_is_free(): void
    {
        $job = $this->booked();

        Appointment::whereKey($job->id)->update(['status' => 'cancelled']);

        $this->assertFalse($this->hourIsTaken($job));
    }

    private function booked(): Appointment
    {
        $job = Appointment::create([
            'company_id' => $this->company->id, 'user_id' => User::factory()->create()->id, 'status' => 'scheduled',
            'service_title' => 'Gate repair', 'time_estimate_minutes' => 60,
            'scheduled_at' => Date::parse('2026-10-06 10:00', Timezone::BUSINESS)->utc(),
        ]);
        $this->calendar->refresh()->markAsBusy((string) ($job->scheduled_at?->toIso8601String()), 60, $job->id);

        return $job;
    }

    private function hourIsTaken(Appointment $job): bool
    {
        return resolve(AvailabilityService::class)->hasConflict($this->company->id, $this->present($job->scheduled_at), $this->present($job->scheduled_at?->copy()->addHour()), respectWorkingHours: false, includeExternalCalendars: false);
    }
}
