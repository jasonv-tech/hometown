<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\JobReferral;
use App\Models\User;
use App\Support\TeamInbox;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

/**
 * Referring a job: where pros have signed up nearby, the pro picks one from a list; where none has, it works like the
 * website, and the pro presses Refer so the Hometown staff find someone by hand. More in
 * docs/internal/audit/NobodyNearbyIsNotADeadEndTest.md.
 */
final class NobodyNearbyIsNotADeadEndTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_pro_can_hand_a_job_to_the_team(): void
    {
        Mail::fake();
        $pro = $this->contractor();
        $job = $this->jobOf($pro);

        Sanctum::actingAs($pro);
        $this->postJson('/api/app/job-referrals/to-staff', [
            'appointment_id' => $job->id,
            'reason' => 'Booked solid this week',
        ])->assertCreated();

        $referral = JobReferral::sole();
        $this->assertNull($referral->to_user_id, 'a hand-off has no recipient yet');
        $this->assertSame(JobReferral::STATUS_OPEN, $referral->status);
        $this->assertSame($pro->id, $referral->from_user_id);
    }

    /**
     * No expiry. A hand-off that lapses over a weekend puts the job back on the
     * calendar of the pro who already said they cannot do it, silently.
     */
    public function test_it_does_not_quietly_expire(): void
    {
        Mail::fake();
        $pro = $this->contractor();

        Sanctum::actingAs($pro);
        $this->postJson('/api/app/job-referrals/to-staff', [
            'appointment_id' => $this->jobOf($pro)->id,
        ])->assertCreated();

        $this->assertNull(JobReferral::sole()->expires_at);
    }

    /**
     * Telling the team is the point of the button. Asserted on the send itself rather than with Mail::assertSentCount,
     * which counts Mailable classes and never sees a raw send, it reported zero while the mail was going out perfectly
     * well.
     */
    public function test_the_team_is_told(): void
    {
        $recipients = TeamInbox::addresses();

        Mail::shouldReceive('raw')
            ->times(count($recipients))
            ->andReturnNull();

        $pro = $this->contractor();
        $job = $this->jobOf($pro);

        Sanctum::actingAs($pro);
        $this->postJson('/api/app/job-referrals/to-staff', [
            'appointment_id' => $job->id,
        ])->assertCreated();
    }

    /** And the mail says which job, so nobody has to go looking for it. */
    public function test_the_mail_says_which_job_and_who_sent_it(): void
    {
        $body = null;
        Mail::shouldReceive('raw')
            ->andReturnUsing(function (mixed $text) use (&$body): null {
                $body ??= $text;

                return null;
            });

        $pro = $this->contractor();
        $job = $this->jobOf($pro);

        Sanctum::actingAs($pro);
        $this->postJson('/api/app/job-referrals/to-staff', [
            'appointment_id' => $job->id,
            'reason' => 'Booked solid this week',
        ])->assertCreated();

        $this->assertStringContainsString('Sign post installation', Typed::string($body));
        $this->assertStringContainsString('12202 Old Highway 67', Typed::string($body));
        $this->assertStringContainsString($pro->email, Typed::string($body));
        $this->assertStringContainsString('Booked solid this week', Typed::string($body));
    }

    /**
     * A mail server having a bad morning must not swallow the hand-off. The
     * row is the record; the email is a courtesy on top of it.
     */
    public function test_the_referral_survives_a_mail_failure(): void
    {
        Mail::shouldReceive('raw')->andThrow(new RuntimeException('smtp down'));
        $pro = $this->contractor();

        Sanctum::actingAs($pro);
        $this->postJson('/api/app/job-referrals/to-staff', [
            'appointment_id' => $this->jobOf($pro)->id,
        ])->assertCreated();

        $this->assertSame(1, JobReferral::count());
    }

    public function test_somebody_elses_job_is_not_yours_to_hand_over(): void
    {
        Mail::fake();
        $mine = $this->contractor();
        $theirs = $this->jobOf($this->contractor());

        Sanctum::actingAs($mine);
        $this->postJson('/api/app/job-referrals/to-staff', [
            'appointment_id' => $theirs->id,
        ])->assertForbidden();

        $this->assertSame(0, JobReferral::count());
    }

    /** One live hand-off at a time, same as referring to a named pro. */
    public function test_it_will_not_double_hand_the_same_job(): void
    {
        Mail::fake();
        $pro = $this->contractor();
        $job = $this->jobOf($pro);

        Sanctum::actingAs($pro);
        $this->postJson('/api/app/job-referrals/to-staff', ['appointment_id' => $job->id])
            ->assertCreated();
        $this->postJson('/api/app/job-referrals/to-staff', ['appointment_id' => $job->id])
            ->assertStatus(409);

        $this->assertSame(1, JobReferral::count());
    }

    /** And it does not collide with a referral already sent to a named pro. */
    public function test_a_job_already_offered_to_a_pro_is_not_handed_over_too(): void
    {
        Mail::fake();
        $pro = $this->contractor();
        $job = $this->jobOf($pro);

        JobReferral::create([
            'appointment_id' => $job->id,
            'from_user_id' => $pro->id,
            'to_user_id' => $this->contractor()->id,
            'status' => JobReferral::STATUS_OPEN,
            'expires_at' => now()->addDays(3),
        ]);

        Sanctum::actingAs($pro);
        $this->postJson('/api/app/job-referrals/to-staff', ['appointment_id' => $job->id])
            ->assertStatus(409);
    }

    private function contractor(): User
    {
        $user = User::factory()->create([
            'is_contractor' => true,
            'contractor_status' => User::CONTRACTOR_STATUS_APPROVED,
        ]);
        Company::create([
            'owner_id' => $user->id,
            'name' => 'Whitfield Fence & Deck',
            'is_active' => true,
            'is_admin' => false,
        ]);

        return $user;
    }

    private function jobOf(User $contractor): Appointment
    {
        return Appointment::create([
            'user_id' => User::factory()->create()->id,
            'company_id' => $contractor->companies()->firstOrFail()->id,
            'service_title' => 'Sign post installation',
            'service_address' => '12202 Old Highway 67, Biloxi, MS',
            'scheduled_at' => now()->addDays(2),
            'status' => 'scheduled',
        ]);
    }
}
