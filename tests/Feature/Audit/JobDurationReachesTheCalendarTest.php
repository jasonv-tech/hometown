<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\AppJob;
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
use Illuminate\Support\Str;
use Override;
use Tests\TestCase;

/**
 * How long the work takes has to be how long the calendar holds. ContractorJobLinker copies time_estimate_minutes onto
 * the job when an appointment is created, and nothing ever copies it back. More in
 * docs/internal/audit/JobDurationReachesTheCalendarTest.md.
 */
final class JobDurationReachesTheCalendarTest extends TestCase
{
    use RefreshDatabase;

    private User $contractor;

    private Company $company;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Date::setTestNow(Date::parse('2026-09-01 09:00:00', Timezone::BUSINESS));

        $this->contractor = User::factory()->create(['is_contractor' => true]);
        $this->company = Company::create([
            'owner_id' => $this->contractor->id,
            'name' => 'Duration Co',
            'is_active' => true,
        ]);

        ProviderAvailability::create([
            'company_id' => $this->company->id, 'date' => null,
            'slots' => [['start' => '08:00', 'end' => '18:00']],
            'work_days' => [1, 2, 3, 4, 5], 'vacation_days' => [], 'busy_slots' => [],
            'is_active' => true, 'is_generated' => true,
        ]);
    }

    #[Override]
    protected function tearDown(): void
    {
        Date::setTestNow();
        parent::tearDown();
    }

    public function test_stretching_a_job_on_the_phone_stretches_the_booking(): void
    {
        [$job, $appointment] = $this->bookedJob(60);

        $this->actingAs($this->contractor)
            ->patchJson("/api/jobs/{$job->client_id}", $this->sync($job, [
                'duration_minutes' => 360,
            ]))
            ->assertOk();

        $this->assertSame(
            360,
            Typed::int($appointment->refresh()->time_estimate_minutes),
            'the job says six hours and the calendar still holds one',
        );
    }

    public function test_the_hour_it_holds_on_the_calendar_grows_with_it(): void
    {
        [$job, , $at] = $this->bookedJob(60);

        $this->actingAs($this->contractor)
            ->patchJson("/api/jobs/{$job->client_id}", $this->sync($job, [
                'duration_minutes' => 360,
            ]))
            ->assertOk();

        // Somebody at 13:00 is inside a job that now runs 09:00 to 15:00.
        $this->assertTrue(
            resolve(AvailabilityService::class)->hasConflict(
                $this->company->id,
                $at->copy()->setTime(13, 0),
                $at->copy()->setTime(14, 0),
                respectWorkingHours: false,
                includeExternalCalendars: false,
            ),
            'the assistant would drop another customer into the middle of it',
        );
    }

    public function test_an_unbooked_job_changes_nothing_it_does_not_own(): void
    {
        $job = AppJob::create([
            'user_id' => $this->contractor->id,
            'client_id' => (string) Str::uuid(),
            'status' => 'estimated',
            'service_title' => 'Not booked',
            'duration_minutes' => 60,
            'updated_at_ms' => 1_700_000_000_000,
        ]);

        $this->actingAs($this->contractor)
            ->patchJson("/api/jobs/{$job->client_id}", [
                'client_id' => $job->client_id,
                'status' => 'estimated',
                'service_title' => 'Not booked',
                'duration_minutes' => 300,
                'updated_at_ms' => $job->updated_at_ms + 1000,
            ])
            ->assertOk();

        $this->assertSame(300, (int) $job->refresh()->duration_minutes);
        $this->assertSame(0, Appointment::count());
    }

    /**
     * A cancelled appointment does not own an hour any more, so nothing should be written to it, the same rule
     * scheduled_at already follows.
     */
    public function test_a_cancelled_booking_is_left_alone(): void
    {
        [$job, $appointment] = $this->bookedJob(60);
        $appointment->forceFill(['status' => 'cancelled'])->save();

        $this->actingAs($this->contractor)
            ->patchJson("/api/jobs/{$job->client_id}", $this->sync($job, [
                'duration_minutes' => 360,
            ]))
            ->assertOk();

        $this->assertSame(60, Typed::int($appointment->refresh()->time_estimate_minutes));
    }

    /**
     * A job long enough to outrun the overlap scan is still in the way. There is no stored end time, so hasConflict()
     * looks backwards a fixed window to find work that is still running. More in
     * docs/internal/audit/JobDurationReachesTheCalendarTest.md.
     */
    public function test_a_job_that_started_days_ago_is_still_in_the_way(): void
    {
        $start = Date::now(Timezone::BUSINESS)->addWeek()->next(Carbon::MONDAY)->setTime(8, 0);

        Appointment::create([
            'company_id' => $this->company->id,
            'user_id' => $this->contractor->id,
            'status' => 'scheduled',
            'scheduled_at' => $start,
            // four days
            'time_estimate_minutes' => 4 * 24 * 60,
            'service_title' => 'Whole-house repipe',
        ]);

        $this->assertTrue(
            resolve(AvailabilityService::class)->hasConflict(
                $this->company->id,
                $start->copy()->addDays(3)->setTime(10, 0),
                $start->copy()->addDays(3)->setTime(11, 0),
                respectWorkingHours: false,
                includeExternalCalendars: false,
            ),
            'a four-day job outran the overlap scan and its third day read as free',
        );
    }

    /**
     * Nothing is a valid duration for "not given". An edit that omits it
     * must not shrink a six-hour booking back to the default hour.
     */
    public function test_an_edit_that_says_nothing_about_time_changes_nothing(): void
    {
        [$job, $appointment] = $this->bookedJob(360);

        $this->actingAs($this->contractor)
            ->patchJson("/api/jobs/{$job->client_id}", [
                'client_id' => $job->client_id,
                'status' => 'scheduled',
                'service_title' => 'Tile floor, renamed',
                'scheduled_at' => $job->scheduled_at?->toIso8601String(),
                'updated_at_ms' => $job->updated_at_ms + 1000,
            ])
            ->assertOk();

        $this->assertSame(360, Typed::int($appointment->refresh()->time_estimate_minutes));
    }

    /**
     * @return array{AppJob, Appointment, Carbon}
     */
    private function bookedJob(int $minutes = 60): array
    {
        $at = Date::now(Timezone::BUSINESS)->addWeek()->next(Carbon::TUESDAY)->setTime(9, 0);

        $appointment = Appointment::create([
            'company_id' => $this->company->id,
            'user_id' => $this->contractor->id,
            'status' => 'scheduled',
            'scheduled_at' => $at,
            'time_estimate_minutes' => $minutes,
            'service_title' => 'Tile floor',
        ]);

        $job = AppJob::create([
            'user_id' => $this->contractor->id,
            'client_id' => (string) Str::uuid(),
            'appointment_id' => $appointment->id,
            'status' => 'scheduled',
            'service_title' => 'Tile floor',
            'scheduled_at' => $at,
            'duration_minutes' => $minutes,
            'updated_at_ms' => 1_700_000_000_000,
        ]);

        return [$job, $appointment, $at];
    }

    /** The payload the app sends for any edit at all.
     * @param  array<string, int>  $overrides
     * @return array{client_id: int|string|null, status: int|string, service_title: int|string, scheduled_at: int|string|null, duration_minutes: int|null, updated_at_ms: int, ...<string, int>}
     */
    private function sync(AppJob $job, array $overrides = []): array
    {
        return array_merge([
            'client_id' => $job->client_id,
            'status' => 'scheduled',
            'service_title' => $job->service_title,
            'scheduled_at' => $job->scheduled_at?->toIso8601String(),
            'duration_minutes' => $job->duration_minutes,
            'updated_at_ms' => $job->updated_at_ms + 1000,
        ], $overrides);
    }
}
