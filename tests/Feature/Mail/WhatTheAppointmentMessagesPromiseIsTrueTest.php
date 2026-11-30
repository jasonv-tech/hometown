<?php

declare(strict_types=1);

namespace Tests\Feature\Mail;

use App\Enums\CancellationReason;
use App\Mail\AppointmentNotificationMail;
use App\Mail\AppointmentStaleWarningMail;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\User;
use App\Notifications\AppointmentNotifier;
use App\Notifications\Copy\AppointmentTextCopy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Override;
use Tests\TestCase;

/**
 * The second overdue-job email said the job would cancel "tomorrow" when it had twelve days left, its button opened a
 * page that does not exist, and its times were in UTC. Customer emails said "reply to this email" when the reply went
 * nowhere, and Spanish texts wrote their dates in English.
 */
final class WhatTheAppointmentMessagesPromiseIsTrueTest extends TestCase
{
    use RefreshDatabase;

    private User $pro;

    private User $customer;

    private Company $company;

    private Appointment $appointment;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->pro = User::factory()->create(['first_name' => 'Dana', 'email' => 'dana@whitfieldfence.test']);
        $this->company = Company::create(['owner_id' => $this->pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $this->customer = User::factory()->create(['first_name' => 'Maria', 'last_name' => 'Lopez', 'email' => 'maria@example.test']);
        $this->appointment = Appointment::create([
            'company_id' => $this->company->id, 'user_id' => $this->customer->id, 'status' => 'scheduled',
            // 3:00 PM in Biloxi.
            'scheduled_at' => Date::parse('2026-10-02 15:00', 'America/Chicago')->utc(),
            'service_title' => 'Gate repair', 'price' => 180,
        ]);
    }

    public function test_the_last_overdue_reminder_opens_the_job_and_gives_the_real_deadline(): void
    {
        $mail = new AppointmentStaleWarningMail($this->reloaded($this->appointment), $this->pro, warningNumber: 2, hoursOverdue: 72, daysUntilCancel: 11);

        // Whose job it is, in the subject: a pro with two fence jobs knows which without opening it.
        $this->assertSame('Reminder: Gate repair for Maria Lopez still needs an update', $mail->envelope()->subject);
        $last = new AppointmentStaleWarningMail($this->reloaded($this->appointment), $this->pro, warningNumber: 3, hoursOverdue: 288, daysUntilCancel: 2);
        $this->assertSame("Last reminder: we'll cancel Gate repair for Maria Lopez in 2 days unless you update it", $last->envelope()->subject);
        $html = $this->asRead($mail->render());
        $this->assertStringContainsString(url('/portal/contractor/projects/'.$this->appointment->id), $html);
        $this->get('/portal/contractor/projects/'.$this->appointment->id)->assertRedirect();
        $this->assertStringContainsString('in 11 days', $html);
        $this->assertStringContainsString('Oct 2, 2026 at 3:00 PM', $html);
        $this->assertStringContainsString('3 days ago', $html);
        $this->assertStringNotContainsString('tomorrow', $html);
        // Marking the job done in the app leaves the booking open, and this email would still come.
        $this->assertStringContainsString('If you already marked it done in the app, open the job with the button below and mark it done there too.', $html);
    }

    public function test_a_customer_is_told_to_reply_only_when_the_reply_reaches_the_pro(): void
    {
        $this->company->forceFill(['business_email' => 'office@whitfieldfence.test'])->save();
        $html = new AppointmentNotificationMail('cancelled', $this->reloaded($this->appointment), $this->customer)->render();
        $this->assertStringContainsString('reply to this email to reach Whitfield Fence &amp; Deck', $html);

        // No business address, and the owner signed up with a placeholder: a reply would reach nobody.
        $this->company->forceFill(['business_email' => null])->save();
        $this->pro->forceFill(['email' => 'dana@phone-signup.local'])->save();
        $mail = new AppointmentNotificationMail('cancelled', $this->reloaded($this->appointment), $this->customer);
        $html = $this->asRead($mail->render());
        $this->assertSame([], $mail->envelope()->replyTo);
        $this->assertStringNotContainsString('reply to this email', $html);
        $this->assertStringContainsString('call us at (601) 385-1449', $html);
    }

    /** The team called it off and the pro does not know why: a call and a reply both reach the team. */
    public function test_a_job_the_team_called_off_is_answered_by_the_team(): void
    {
        $this->company->forceFill(['business_email' => 'office@whitfieldfence.test'])->save();
        $this->appointment->forceFill(['status' => 'declined', 'cancellation_reason' => CancellationReason::TeamDeclined])->save();

        $mail = new AppointmentNotificationMail('booking_declined', $this->reloaded($this->appointment), $this->customer);

        $this->assertTrue($mail->hasReplyTo('support@hometownworkforce.com'));
        $this->assertFalse($mail->hasReplyTo('office@whitfieldfence.test'));
    }

    public function test_a_spanish_text_writes_its_date_in_spanish(): void
    {
        $this->customer->forceFill(['language' => 'es', 'timezone' => 'America/Chicago'])->save();

        // Homie writes "p. m.", and the abbreviation's own period ends the sentence.
        $this->assertSame(
            'Hometown Workforce: Whitfield Fence & Deck confirmó tu cita de Gate repair para el 2 de octubre a las 3:00 p. m.',
            AppointmentTextCopy::text(AppointmentNotifier::TYPE_ACCEPTED, $this->reloaded($this->appointment), $this->reloaded($this->customer)),
        );
        $this->assertStringEndsWith(
            'el 2 de octubre a las 3:00 p. m.',
            AppointmentTextCopy::text(AppointmentNotifier::TYPE_RESCHEDULED, $this->reloaded($this->appointment), $this->reloaded($this->customer)),
        );
        $this->assertSame(
            'Hometown Workforce: Whitfield Fence & Deck confirmed your Gate repair appointment for Oct 2, 3:00 PM.',
            AppointmentTextCopy::text(AppointmentNotifier::TYPE_ACCEPTED, $this->reloaded($this->appointment), $this->pro->refresh()->forceFill(['language' => 'en', 'timezone' => 'America/Chicago'])),
        );
    }

    /** A request with no day yet, declined, read "del una fecha por confirmar". */
    public function test_a_text_about_a_job_with_no_day_leaves_the_day_out(): void
    {
        $this->appointment->forceFill(['scheduled_at' => null, 'status' => 'pending'])->save();

        $this->customer->forceFill(['language' => 'es'])->save();
        $this->assertSame(
            'Hometown Workforce: Tu cita de Gate repair con Whitfield Fence & Deck no se podrá realizar. Te ayudamos a encontrar a otro profesional: llámanos al (601) 385-1449.',
            AppointmentTextCopy::text(AppointmentNotifier::TYPE_BOOKING_DECLINED, $this->reloaded($this->appointment), $this->reloaded($this->customer)),
        );
        $this->customer->forceFill(['language' => 'en'])->save();
        $this->assertSame(
            'Hometown Workforce: Your Gate repair appointment was cancelled. Questions? Call us at (601) 385-1449.',
            AppointmentTextCopy::text(AppointmentNotifier::TYPE_CANCELLED, $this->reloaded($this->appointment), $this->reloaded($this->customer)),
        );
    }

    public function test_the_portal_address_on_its_own_leads_home(): void
    {
        $this->get('/portal')->assertRedirect('/login');

        $this->actingAs($this->customer)->get('/login')->assertRedirect('/portal/client');
    }
}
