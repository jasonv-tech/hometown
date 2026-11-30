<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\AppJob;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\ProviderAvailability;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Iterator;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * The reschedule that moved the contractor and left the customer behind. More in
 * docs/internal/audit/AppJobRescheduleTest.md.
 */
final class AppJobRescheduleTest extends TestCase
{
    use RefreshDatabase;

    private User $contractor;

    private Company $company;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->contractor = User::factory()->create(['is_contractor' => true]);
        $this->company = Company::create([
            'owner_id' => $this->contractor->id,
            'name' => 'Whitfield Fence & Deck',
            'is_active' => true,
        ]);

        // Monday to Friday, 8 to 6, so the times below are inside hours and a
        // refusal can only ever mean a real conflict.
        ProviderAvailability::updateOrCreate(
            ['company_id' => $this->company->id, 'date' => null],
            [
                'slots' => collect(range(1, 5))
                    ->map(fn (int $d): array => ['day' => $d, 'start' => '08:00', 'end' => '18:00'])
                    ->all(),
                'work_days' => [1, 2, 3, 4, 5],
                'busy_slots' => [],
                'is_generated' => true,
                'is_active' => true,
            ],
        );
    }

    /**
     * The sync endpoint does not move bookings. It never did safely, and now it does not pretend to: a job whose
     * payload disagrees with its appointment is pulled back onto the appointment's time. More in
     * docs/internal/audit/AppJobRescheduleTest.md.
     */
    public function test_the_sync_endpoint_never_moves_a_booking(): void
    {
        [$job, $appointment] = $this->bookedJob($this->at('9:00'));

        $this->swipeReschedule($job, $this->at('14:00'))->assertOk();

        $this->assertSame(
            $this->at('9:00')->toDateTimeString(),
            $appointment->refresh()->scheduled_at?->utc()->toDateTimeString(),
            "a plain job sync moved somebody's booking",
        );
        $this->assertSame(
            $this->at('9:00')->toDateTimeString(),
            $job->refresh()->scheduled_at?->utc()->toDateTimeString(),
            'and the job must not be left disagreeing with it either',
        );
    }

    public function test_a_booked_job_cannot_be_parked_on_an_occupied_hour(): void
    {
        [, $taken] = $this->bookedJob($this->at('9:00'));
        [$mover] = $this->bookedJob($this->at('14:00'));

        $this->swipeReschedule($mover, $this->at('9:00'))->assertOk();

        $this->assertSame(
            $this->at('14:00')->toDateTimeString(),
            $mover->refresh()->scheduled_at?->utc()->toDateTimeString(),
            'the job landed on an hour somebody else owns',
        );
        $this->assertSame(
            $this->at('9:00')->toDateTimeString(),
            $taken->refresh()->scheduled_at?->utc()->toDateTimeString(),
        );
    }

    public function test_a_time_outside_working_hours_cannot_be_parked_either(): void
    {
        [$job, $appointment] = $this->bookedJob($this->at('9:00'));

        $this->swipeReschedule($job, $this->at('22:00'))->assertOk();

        $this->assertSame(
            $this->at('9:00')->toDateTimeString(),
            $job->refresh()->scheduled_at?->utc()->toDateTimeString(),
        );
        $this->assertSame(
            $this->at('9:00')->toDateTimeString(),
            $appointment->refresh()->scheduled_at?->utc()->toDateTimeString(),
        );
    }

    /**
     * A manual job with no appointment is nobody's booking. It stays a plain
     * column write, including into the past, because that is how a contractor
     * records work they already did.
     */
    public function test_a_manual_job_still_moves_freely(): void
    {
        $job = AppJob::create([
            'user_id' => $this->contractor->id,
            'client_id' => (string) Str::uuid(),
            'status' => 'scheduled',
            'service_title' => 'Gutter cleaning',
            'scheduled_at' => $this->at('9:00'),
            'updated_at_ms' => 1_700_000_000_000,
        ]);

        $yesterday = Date::now()->subDay()->setTime(9, 0);

        $this->swipeReschedule($job, $yesterday)->assertOk();

        $this->assertSame(
            $yesterday->utc()->toDateTimeString(),
            $job->refresh()->scheduled_at?->utc()->toDateTimeString(),
        );
    }

    /** Everything else about a booked job is still editable without ceremony. */
    public function test_editing_a_booked_job_without_moving_it_is_untouched(): void
    {
        [$job, $appointment] = $this->bookedJob($this->at('9:00'));

        $this->actingAs($this->contractor)
            ->patchJson("/api/jobs/{$job->client_id}", [
                'client_id' => $job->client_id,
                'status' => 'scheduled',
                'service_title' => 'Multi-Task Handyman, Cleaning and Gutters',
                'scheduled_at' => $this->at('9:00')->toIso8601String(),
                'updated_at_ms' => $job->updated_at_ms + 1000,
            ])
            ->assertOk();

        $this->assertSame(
            'Multi-Task Handyman, Cleaning and Gutters',
            $job->refresh()->service_title,
        );
        $this->assertSame(
            $this->at('9:00')->toDateTimeString(),
            $appointment->refresh()->scheduled_at?->utc()->toDateTimeString(),
        );
    }

    // What a stale phone must never be able to do

    /**
     * Ticking a checkbox must not move the customer. The app puts scheduled_at in every job.update body and enqueues
     * one for any change at all, a title, a note, a ticked punch-list task. More in
     * docs/internal/audit/AppJobRescheduleTest.md.
     */
    public function test_a_stale_edit_does_not_drag_the_customer_back(): void
    {
        [$job, $appointment] = $this->bookedJob($this->at('9:00'));

        // The assistant moved it later, the way a customer asking for another
        // day does. The phone still holds nine o'clock.
        $appointment->forceFill(['scheduled_at' => $this->at('15:00')])->save();

        $this->actingAs($this->contractor)
            ->patchJson("/api/jobs/{$job->client_id}", [
                'client_id' => $job->client_id,
                'status' => 'scheduled',
                'service_title' => 'Multi-Task Handyman and Cleaning Visit',
                'notes' => 'Gate code is 4417',
                'scheduled_at' => $this->at('9:00')->toIso8601String(),
                'updated_at_ms' => $job->updated_at_ms + 1000,
            ])
            ->assertOk();

        $this->assertSame(
            $this->at('15:00')->toDateTimeString(),
            $appointment->refresh()->scheduled_at?->utc()->toDateTimeString(),
            'a note edit moved the customer back to a time nobody agreed to',
        );
        $this->assertSame('Gate code is 4417', $job->refresh()->notes);
    }

    /**
     * And the phone has to be told, or it keeps showing the time it sent. The pull skips any row whose local copy is
     * newer, so a job left holding a time the server did not accept never corrects itself.
     */
    public function test_the_job_is_pulled_back_onto_the_appointments_time(): void
    {
        [$job, $appointment] = $this->bookedJob($this->at('9:00'));
        $appointment->forceFill(['scheduled_at' => $this->at('15:00')])->save();

        $sentMs = $job->updated_at_ms + 1000;

        $this->actingAs($this->contractor)
            ->patchJson("/api/jobs/{$job->client_id}", [
                'client_id' => $job->client_id,
                'status' => 'scheduled',
                'service_title' => $job->service_title,
                'scheduled_at' => $this->at('9:00')->toIso8601String(),
                'updated_at_ms' => $sentMs,
            ])
            ->assertOk();

        $fresh = $job->fresh();
        $this->assertSame(
            $this->at('15:00')->toDateTimeString(),
            $fresh?->scheduled_at?->utc()->toDateTimeString(),
            'the job kept a time its own appointment does not have',
        );
        $this->assertGreaterThan(
            $sentMs,
            $fresh->updated_at_ms,
            'without a newer stamp the phone never pulls the correction',
        );
    }

    /**
     * An appointment mid-flight is still somebody's booking. status is stamped `rescheduled` by the assistant and never
     * set back, and `on_route` / `in_progress` are ordinary live states. Treating anything but `scheduled` as "no
     * appointment here" put the original bug straight back for every job that had already been moved once.
     */
    public static function liveStatuses(): Iterator
    {
        yield ['rescheduled'];
        yield ['on_route'];
        yield ['in_progress'];
    }

    #[DataProvider('liveStatuses')]
    public function test_a_job_mid_flight_is_still_protected(string $status): void
    {
        $this->bookedJob($this->at('9:00'));
        [$mover, $appointment] = $this->bookedJob($this->at('14:00'));
        $appointment->forceFill(['status' => $status])->save();

        $this->swipeReschedule($mover, $this->at('9:00'));

        $this->assertSame(
            $this->at('14:00')->toDateTimeString(),
            $mover->refresh()->scheduled_at?->utc()->toDateTimeString(),
            "a {$status} appointment let its job land on an occupied hour",
        );
    }

    /** A Wednesday, so nothing lands on a weekend by accident. */
    private function at(string $time): Carbon
    {
        return Date::parse('next wednesday '.$time, 'America/Chicago')->utc();
    }

    /**
     * @return array{AppJob, Appointment}
     */
    private function bookedJob(Carbon $when): array
    {
        $appointment = Appointment::create([
            'user_id' => User::factory()->create()->id,
            'company_id' => $this->company->id,
            'scheduled_at' => $when,
            'status' => 'scheduled',
            'time_estimate_minutes' => 60,
        ]);

        $job = AppJob::create([
            'user_id' => $this->contractor->id,
            'client_id' => (string) Str::uuid(),
            'appointment_id' => $appointment->id,
            'status' => 'scheduled',
            'service_title' => 'Multi-Task Handyman and Cleaning Visit',
            'scheduled_at' => $when,
            'updated_at_ms' => 1_700_000_000_000,
        ]);

        return [$job, $appointment];
    }

    /**
     * What the app's swipe sends: the whole job row, with a new time.
     *
     * @return TestResponse<Response>
     */
    private function swipeReschedule(AppJob $job, Carbon $to): TestResponse
    {
        return $this->actingAs($this->contractor)->patchJson("/api/jobs/{$job->client_id}", [
            'client_id' => $job->client_id,
            'status' => 'scheduled',
            'service_title' => $job->service_title,
            'scheduled_at' => $to->toIso8601String(),
            'updated_at_ms' => $job->updated_at_ms + 1000,
        ]);
    }
}
