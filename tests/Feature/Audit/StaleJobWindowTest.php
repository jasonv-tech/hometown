<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Mail\AppointmentAutoCancelledMail;
use App\Mail\AppointmentStaleWarningMail;
use App\Models\AppJob;
use App\Models\Appointment;
use App\Models\ChatThread;
use App\Models\Company;
use App\Models\Notification;
use App\Models\User;
use App\Services\ContractorJobLinker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Mail;
use Override;
use Tests\TestCase;

/**
 * How long a job stays open before the platform closes it, and what survives when it does. Two weeks: many jobs take
 * return visits, and a job closed too early cannot be marked finished. Two commands could cancel the work. More
 * in docs/internal/audit/StaleJobWindowTest.md.
 */
final class StaleJobWindowTest extends TestCase
{
    use RefreshDatabase;

    private User $contractor;

    private Company $company;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->contractor = User::factory()->create();
        $this->company = Company::create([
            'owner_id' => $this->contractor->id,
            'name' => 'Co',
            'is_active' => true,
        ]);
    }

    /**
     * The sweep reads statuses it skipped before ("rescheduled", "arrived", the old numbers), so its first night found
     * jobs months past the window that nobody had warned about, and cancelled them all at once with an email to each
     * side.
     */
    public function test_a_job_already_past_the_window_is_warned_three_times_before_it_is_cancelled(): void
    {
        $appt = $this->overdueBy(24 * 90, warnings: 0);

        foreach ([1, 2, 3] as $night => $warnings) {
            $this->travel($night === 0 ? 0 : 25)->hours();
            $this->command('appointments:autocheck')->assertExitCode(0);
            $this->assertSame(['scheduled', $warnings], [$appt->refresh()->status, $appt->refresh()->stale_warnings_sent]);
        }

        Mail::assertQueued(AppointmentStaleWarningMail::class, 3);
        Mail::assertNotQueued(AppointmentAutoCancelledMail::class);

        $this->travel(25)->hours();
        $this->command('appointments:autocheck')->assertExitCode(0);
        $this->assertSame('cancelled', $appt->refresh()->status);
    }

    public function test_a_job_between_return_visits_is_not_cancelled_after_three_days(): void
    {
        $appt = $this->overdueBy(24 * 5);

        $this->command('appointments:autocheck')->assertExitCode(0);

        $this->assertSame(
            'scheduled',
            $appt->refresh()->status,
            'five days overdue used to be cancelled; his jobs take longer than that',
        );
    }

    public function test_a_job_is_still_cancelled_once_the_window_really_passes(): void
    {
        $appt = $this->overdueBy(24 * 15);

        $this->command('appointments:autocheck')->assertExitCode(0);

        $this->assertSame('cancelled', $appt->refresh()->status);
    }

    /**
     * The customer's page and bell said only "Your appointment was cancelled", beside an email that
     * explained it was never marked done and could still be rated; the bell had nothing at all.
     */
    public function test_the_customer_and_the_pro_are_told_why_in_the_bell_too(): void
    {
        $customer = User::factory()->create(['first_name' => 'Jane']);
        $appt = $this->overdueBy(24 * 15);
        $appt->update(['user_id' => $customer->id]);

        $this->company->update(['name' => 'Whitfield Fence & Deck']);

        $this->command('appointments:autocheck')->assertExitCode(0);

        $this->assertSame(1, Notification::where('receiver_id', $customer->id)->count());
        $bell = fn (User $reader): ?string => Notification::where('receiver_id', $reader->id)->sole()->message;
        $this->assertStringStartsWith('Your Blinds installation appointment with Whitfield Fence & Deck on ', ($bell($customer) ?? ''));
        $this->assertStringContainsString('was never marked done, so we cancelled it.', (string) $bell($customer));
        $this->assertStringContainsString('was never marked done, so it was cancelled. You can still mark it done.', (string) $bell($this->contractor));
        $this->assertSame('If the work was done, you can still rate it. If not, Homie can find you a new time.', $appt->refresh()->nextStepForTheCustomer());
    }

    /** The third warning said "1 day"; a run that started a second earlier than yesterday's waited another day. */
    public function test_the_day_after_the_last_warning_is_the_next_run_even_a_second_early(): void
    {
        $appt = $this->overdueBy(24 * 20);
        $appt->forceFill(['stale_warning_last_at' => Date::now()->subHours(24)->addSecond()])->save();

        $this->command('appointments:autocheck')->assertExitCode(0);

        $this->assertSame('cancelled', $appt->refresh()->status);
    }

    public function test_the_window_is_configurable(): void
    {
        config(['offer.stale_job_hours' => 72]);
        $appt = $this->overdueBy(24 * 5);

        $this->command('appointments:autocheck')->assertExitCode(0);

        $this->assertSame('cancelled', $appt->refresh()->status);
    }

    public function test_cancelling_switches_the_assistant_off(): void
    {
        $appt = $this->overdueBy(24 * 15);
        $thread = ChatThread::create([
            'origin_type' => 'sms',
            'session_id' => 'sms:+15550001111|+15550002222',
            'appointment_id' => $appt->id,
            'is_guest' => true,
            'is_ai_active' => true,
        ]);

        $this->command('appointments:autocheck')->assertExitCode(0);

        // Two weeks of a bot answering about a booking the server already cancelled is two weeks of Telnyx and OpenAI
        // spend, and a customer told about an appointment that does not exist.
        $this->assertFalse((bool) $thread->refresh()->is_ai_active);
    }

    public function test_a_job_the_contractor_already_marked_done_is_never_reopened(): void
    {
        // The close-out lives on the phone. The appointment can be cancelled long afterwards, and the linker must not
        // stamp the job back to 'cancelled' with a fresh updated_at_ms, or the phone takes the downgrade and the
        // finished job comes back as cancelled.
        $appt = $this->overdueBy(24 * 15);

        // The appointment already has its job, the observer mints one on create. This is the row the phone holds, so
        // close it out there.
        $job = AppJob::where('appointment_id', $appt->id)->firstOrFail();
        $job->update(['status' => 'completed', 'updated_at_ms' => now()->valueOf()]);

        $appt->update(['status' => 'cancelled', 'cancellation_reason' => 'auto_cancelled_inactivity']);
        resolve(ContractorJobLinker::class)->link($this->reloaded($appt));

        $this->assertSame('completed', $job->refresh()->status);
    }

    public function test_an_open_job_still_follows_the_appointment(): void
    {
        // The guard must only protect a finished job, not freeze every job.
        $appt = $this->overdueBy(24 * 15);
        $job = AppJob::where('appointment_id', $appt->id)->firstOrFail();
        $this->assertSame('scheduled', $job->status);

        $appt->update(['status' => 'cancelled']);
        resolve(ContractorJobLinker::class)->link($this->reloaded($appt));

        $this->assertSame('cancelled', $job->refresh()->status);
    }

    /** A job left open, and by default already given its three warnings, the last two days ago. */
    private function overdueBy(int $hours, int $warnings = 3, string $status = 'scheduled'): Appointment
    {
        $appointment = Appointment::create([
            'company_id' => $this->company->id,
            'user_id' => $this->contractor->id,
            'status' => $status,
            'scheduled_at' => Date::now()->subHours($hours),
            'service_title' => 'Blinds installation',
        ]);
        $appointment->forceFill([
            'stale_warnings_sent' => $warnings,
            'stale_warning_last_at' => $warnings > 0 ? Date::now()->subDays(2) : null,
        ])->save();

        return $appointment;
    }
}
