<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\AppJob;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\JobReferral;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Booking a job so it can be referred to another pro must not be the action that makes it impossible to refer. More in docs/internal/audit/TheJobHeBookedToReferTest.md.
 */
final class TheJobHeBookedToReferTest extends TestCase
{
    use RefreshDatabase;

    // Booking it yourself now produces something referable

    public function test_a_job_booked_in_the_app_gets_an_appointment(): void
    {
        Sanctum::actingAs($this->contractor());

        $this->postJson('/api/jobs', $this->bookedJob())
            ->assertCreated()
            ->assertJsonPath('data.appointment_remote_id', fn (mixed $id): bool => $id !== null);
    }

    /**
     * The whole point: the app decides whether to draw "Refer this job" from
     * this one field.
     */
    public function test_the_referral_button_has_what_it_renders_on(): void
    {
        Sanctum::actingAs($this->contractor());

        $id = $this->postJson('/api/jobs', $this->bookedJob())
            ->json('data.appointment_remote_id');

        $this->assertNotNull($id, 'no appointment, so no Refer this job button, so no referral');
    }

    /** A lead with no time on it is not a booking, and gets no appointment. */
    public function test_a_lead_with_no_time_gets_nothing(): void
    {
        Sanctum::actingAs($this->contractor());

        $this->postJson('/api/jobs', $this->bookedJob([
            'status' => 'pending',
            'scheduled_at' => null,
        ]))->assertCreated()->assertJsonPath('data.appointment_remote_id', null);
    }

    /** And a lead that later becomes a real booking earns one then. */
    public function test_a_lead_that_becomes_scheduled_earns_one(): void
    {
        Sanctum::actingAs($this->contractor());

        $job = $this->bookedJob(['status' => 'pending', 'scheduled_at' => null]);
        $this->postJson('/api/jobs', $job)->assertCreated();

        $this->patchJson('/api/jobs/'.Typed::string($job['client_id']), array_merge($job, [
            'status' => 'scheduled',
            'scheduled_at' => now()->addDay()->toIso8601String(),
            'updated_at_ms' => now()->valueOf() + 1000,
        ]))->assertOk()->assertJsonPath('data.appointment_remote_id', fn (mixed $id): bool => $id !== null);
    }

    /** Syncing the same job twice must not book it twice. */
    public function test_it_is_booked_once(): void
    {
        $user = $this->contractor();
        Sanctum::actingAs($user);

        $payload = $this->bookedJob();
        $first = $this->postJson('/api/jobs', $payload)->json('data.appointment_remote_id');
        $second = $this->postJson('/api/jobs', $payload)->json('data.appointment_remote_id');

        $this->assertSame($first, $second);
        $this->assertSame(1, Appointment::count(), 'a re-sync booked the job again');
        // Counting only what this code creates is how the duplicate below got
        // out. The appointment was always 1; the jobs were 2.
        $this->assertSame(1, AppJob::count(), 'a re-sync forked the job');
    }

    /**
     * Booking a job must not hand the contractor a second copy of it. Creating an appointment fires
     * AppointmentObserver::created, which asks ContractorJobLinker for the AppJob belonging to (contractor,
     * appointment). More in docs/internal/audit/TheJobHeBookedToReferTest.md.
     */
    public function test_booking_it_does_not_produce_a_second_job(): void
    {
        Sanctum::actingAs($this->contractor());

        $this->postJson('/api/jobs', $this->bookedJob())->assertCreated();

        $this->assertSame(1, Appointment::count());
        $this->assertSame(1, AppJob::count(), 'the contractor got the job twice');
    }

    /**
     * The appointment belongs to the job that asked for it. Written first as `AppJob::first()->client_id`, which passed
     * with the bug in place and without it: the ghost sorted second, so the assertion never looked at it. sole() is the
     * version that actually fails, two rows on one appointment is precisely the broken state.
     */
    public function test_the_appointment_belongs_to_the_job_that_asked(): void
    {
        Sanctum::actingAs($this->contractor());

        $payload = $this->bookedJob();
        $apptId = $this->postJson('/api/jobs', $payload)
            ->json('data.appointment_remote_id');

        $this->assertSame(
            data_get($payload, 'client_id'),
            AppJob::where('appointment_id', $apptId)->sole()->client_id,
            'the row the phone addresses by client_id is not the one holding the appointment',
        );
    }

    /**
     * The phone pulls with `updated_at_ms > since`. Writing the appointment id
     * without touching that column left it strandable on the server: the very
     * device that booked the job could go on never seeing the button.
     */
    public function test_the_phone_is_told_the_appointment_exists(): void
    {
        Sanctum::actingAs($this->contractor());

        $payload = $this->bookedJob();
        $sent = ($payload['updated_at_ms']);
        $this->postJson('/api/jobs', $payload)->assertCreated();

        $this->assertGreaterThan(
            $sent,
            (int) AppJob::first()?->updated_at_ms,
            'the appointment id would never reach the phone that asked for it',
        );
    }

    /**
     * A contractor with no company cannot have an appointment hung off one, and the job still has to save, losing their
     * work over a referral button would be a worse trade than the bug.
     */
    public function test_a_contractor_without_a_company_still_gets_their_job(): void
    {
        Sanctum::actingAs(User::factory()->create(['is_contractor' => true]));

        $this->postJson('/api/jobs', $this->bookedJob())
            ->assertCreated()
            ->assertJsonPath('data.appointment_remote_id', null);

        $this->assertSame(1, AppJob::count());
    }

    public function test_a_pro_sees_referrals_waiting_for_them(): void
    {
        $kyle = $this->contractor();
        $referral = $this->referralTo($kyle);

        Sanctum::actingAs($kyle);
        $this->getJson('/api/app/job-referrals/inbox')
            ->assertOk()
            ->assertJsonPath('data.0.id', $referral->id)
            ->assertJsonPath('data.0.appointment.service_title', 'Swim spa cleaning');
    }

    public function test_accepting_moves_the_job_to_them(): void
    {
        $kyle = $this->contractor();
        $referral = $this->referralTo($kyle);

        Sanctum::actingAs($kyle);
        $this->postJson("/api/app/job-referrals/{$referral->id}/accept")
            ->assertOk()
            ->assertJsonPath('data.status', JobReferral::STATUS_CLAIMED);

        $this->assertSame(
            $kyle->companies()->firstOrFail()->id,
            $referral->refresh()->appointment?->company_id,
            'accepted, and the job stayed with the pro who passed it on',
        );
    }

    public function test_somebody_elses_referral_is_not_yours_to_take(): void
    {
        $referral = $this->referralTo($this->contractor());

        Sanctum::actingAs($this->contractor());
        $this->postJson("/api/app/job-referrals/{$referral->id}/accept")->assertForbidden();
    }

    public function test_a_claimed_referral_cannot_be_claimed_again(): void
    {
        $kyle = $this->contractor();
        $referral = $this->referralTo($kyle);

        Sanctum::actingAs($kyle);
        $this->postJson("/api/app/job-referrals/{$referral->id}/accept")->assertOk();
        $this->postJson("/api/app/job-referrals/{$referral->id}/accept")->assertStatus(422);
    }

    public function test_declining_frees_it_up(): void
    {
        $kyle = $this->contractor();
        $referral = $this->referralTo($kyle);

        Sanctum::actingAs($kyle);
        $this->postJson("/api/app/job-referrals/{$referral->id}/decline")->assertOk();

        $this->assertSame(JobReferral::STATUS_CANCELLED, $referral->refresh()->status);
    }

    private function contractor(): User
    {
        $user = User::factory()->create([
            'is_contractor' => true,
            'contractor_status' => User::CONTRACTOR_STATUS_APPROVED,
            'contractor_verification_status' => User::CONTRACTOR_VERIFICATION_STATUS_VERIFIED,
        ]);

        Company::create([
            'owner_id' => $user->id,
            'name' => 'Precision Paintworks',
            'is_active' => true,
            'is_admin' => false,
        ]);

        return $user;
    }

    /** The payload the app sends when a job is force-booked from a thread.
     * @param  array<string, string|null>  $overrides
     * @return array{client_id: string|null, service_title: string|null, status: string|null, scheduled_at: string|null, duration_minutes: int|string|null, updated_at_ms: float|string|null, ...<string, string|null>}
     */
    private function bookedJob(array $overrides = []): array
    {
        return array_merge([
            'client_id' => (string) Str::uuid(),
            'service_title' => 'Swim spa cleaning',
            'status' => 'scheduled',
            'scheduled_at' => now()->addDay()->toIso8601String(),
            'duration_minutes' => 120,
            'updated_at_ms' => now()->valueOf(),
        ], $overrides);
    }

    // Answering a referral from the phone

    private function referralTo(User $claimer): JobReferral
    {
        $from = $this->contractor();
        Sanctum::actingAs($from);
        $appointmentId = AppJob::whereNotNull('appointment_id')->value('appointment_id')
            ?? $this->postJson('/api/jobs', $this->bookedJob())->json('data.appointment_remote_id');

        return JobReferral::create([
            'appointment_id' => $appointmentId,
            'from_user_id' => $from->id,
            'to_user_id' => $claimer->id,
            'status' => JobReferral::STATUS_OPEN,
            'reason' => 'Booked out this week',
        ]);
    }
}
