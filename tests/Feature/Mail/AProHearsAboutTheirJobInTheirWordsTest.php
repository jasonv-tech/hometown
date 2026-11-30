<?php

declare(strict_types=1);

namespace Tests\Feature\Mail;

use App\Actions\Appointments\CancelAppointmentAction;
use App\Mail\AdminAppointmentScheduledMail;
use App\Mail\AppointmentNotificationMail;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\User;
use App\Notifications\AppointmentNotifier;
use App\Notifications\Copy\AppointmentPushCopy;
use App\Notifications\Copy\AppointmentTextCopy;
use App\Notifications\PushNotifier;
use App\Support\Timezone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Mail;
use Override;
use Tests\TestCase;

/**
 * A pro whose job Homie booked got "Update: Gate repair", written for the
 * customer, with a button into the customer's portal that sent them back out.
 * Reminders, cancellations and new times read the same way.
 */
final class AProHearsAboutTheirJobInTheirWordsTest extends TestCase
{
    use RefreshDatabase;

    private User $pro;

    private User $customer;

    private Appointment $appointment;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->app->instance(PushNotifier::class, new class
        {
            public function send(): void {}
        });
        $this->pro = User::factory()->create(['first_name' => 'Dana', 'email' => 'dana@whitfieldfence.test', 'email_notifications' => true, 'sms_notifications' => false]);
        $company = Company::create(['owner_id' => $this->pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $company->forceFill(['business_email' => 'office@whitfieldfence.test'])->save();
        $this->customer = User::factory()->create(['first_name' => 'Maria', 'last_name' => 'Lopez', 'email' => 'maria@example.test', 'email_notifications' => true, 'sms_notifications' => false]);
        $this->appointment = Appointment::create([
            'company_id' => $company->id, 'user_id' => $this->customer->id, 'status' => 'scheduled',
            'scheduled_at' => now()->addDays(2)->setTime(15, 0), 'service_title' => 'Gate repair',
            'service_address' => '112 Oak St, Biloxi, MS', 'contact_phone' => '+16015550143', 'price' => 180,
        ]);
    }

    public function test_a_new_booking_tells_the_pro_who_what_when_and_where(): void
    {
        resolve(AppointmentNotifier::class)->notifyNewService($this->reloaded($this->appointment));

        $mail = $this->mailTo($this->pro);
        $this->assertStringStartsWith('New booking: Gate repair for Maria Lopez', ($mail->envelope()->subject ?? ''));
        $html = $mail->render();
        $this->assertStringContainsString('Maria Lopez booked Gate repair with you.', $html);
        $this->assertStringContainsString('112 Oak St, Biloxi, MS', $html);
        $this->assertStringContainsString('(601) 555-0143', $html);
        $this->assertStringContainsString(url('/portal/contractor/projects/'.$this->appointment->id), $html);
        $this->assertStringNotContainsString('/portal/client/', $html);
    }

    /** "Call or text them" above a booking with no phone to call. */
    public function test_a_booking_with_no_phone_does_not_ask_the_pro_to_call(): void
    {
        $this->appointment->forceFill(['contact_phone' => null])->save();
        $this->customer->forceFill(['phone' => null])->save();

        resolve(AppointmentNotifier::class)->notifyNewService($this->reloaded($this->appointment));

        $html = $this->mailTo($this->pro)->render();
        $this->assertStringNotContainsString('Call or text them', $html);
        $this->assertStringContainsString('Open the job to message them', $html);
    }

    public function test_a_reminder_and_a_cancellation_read_as_the_pros_job(): void
    {
        $service = resolve(AppointmentNotifier::class);
        $service->notifyDayBeforeReminder($this->reloaded($this->appointment));
        $this->assertStringStartsWith('Tomorrow: Gate repair for Maria Lopez', ($this->mailTo($this->pro)->envelope()->subject ?? ''));

        Mail::fake();
        $service->notifyCancelled($this->reloaded($this->appointment));
        $mail = $this->mailTo($this->pro);
        $this->assertStringStartsWith('Cancelled: Gate repair for Maria Lopez', ($mail->envelope()->subject ?? ''));
        $this->assertStringContainsString('is off your schedule', $mail->render());
    }

    /** The customer's copy is unchanged, and a reply reaches the business. */
    public function test_the_customers_email_answers_to_the_business(): void
    {
        resolve(AppointmentNotifier::class)->notifyNewService($this->reloaded($this->appointment));

        $mail = $this->mailTo($this->customer);
        $this->assertTrue($mail->hasReplyTo('office@whitfieldfence.test'));
        $this->assertStringStartsWith('Scheduled: Gate repair', ($mail->envelope()->subject ?? ''));
        $this->assertFalse($this->mailTo($this->pro)->hasReplyTo('office@whitfieldfence.test'));
    }

    public function test_the_pros_text_names_the_customer(): void
    {

        $this->assertStringStartsWith(
            'Hometown Workforce: New booking. Maria Lopez booked Gate repair for',
            AppointmentTextCopy::text(AppointmentNotifier::TYPE_NEW_SERVICE_BOOKED, $this->reloaded($this->appointment), $this->pro),
        );
        $when = $this->appointment->scheduled_at?->copy()->setTimezone('America/Chicago')->format('M j, g:i A');
        $this->assertStringStartsWith(
            "Hometown Workforce: Your Gate repair appointment on {$when} was cancelled. Questions? Call us at (601) 385-1449.",
            AppointmentTextCopy::text(AppointmentNotifier::TYPE_CANCELLED, $this->reloaded($this->appointment), $this->customer),
        );
    }

    /** "A job was cancelled" whether the customer cancelled ahead or said the visit never happened. */
    public function test_the_pro_hears_who_called_the_job_off(): void
    {
        $this->appointment->forceFill(['scheduled_at' => now()->subDays(3)])->save();

        $this->actingAs($this->customer)->postJson("/portal/client/appointments/{$this->appointment->id}/cancel")->assertOk();

        $html = $this->mailTo($this->pro)->render();
        $this->assertStringContainsString('Maria Lopez told us the Gate repair visit didn’t happen', $html);
    }

    /** Cancelled by the customer on the day, after its hour: the pro read "the time is open again" of an hour already gone. */
    public function test_an_hour_that_has_passed_is_not_open_again(): void
    {
        Date::setTestNow(Date::parse('2026-09-28 15:00', Timezone::BUSINESS));
        $this->appointment->forceFill(['scheduled_at' => Date::parse('2026-09-28 11:00', Timezone::BUSINESS)->utc()])->save();

        $this->actingAs($this->customer)->postJson("/portal/client/appointments/{$this->appointment->id}/cancel")->assertOk();

        $html = $this->mailTo($this->pro)->render();
        $this->assertStringContainsString('Maria Lopez cancelled the Gate repair job. It is off your schedule.', $html);
        $this->assertStringNotContainsString('open again', $html);
    }

    /** The pro's phone said "Your appointment was cancelled." without naming the job or the customer. */
    public function test_the_pros_push_names_the_job_and_the_customer(): void
    {
        $job = $this->appointment->fresh(['company', 'user']);
        $when = $job?->scheduled_at?->copy()->setTimezone('America/Chicago')->format('D, M j \\a\\t g:i A');
        $this->assertInstanceOf(Appointment::class, $job);

        $this->assertSame(['Job cancelled', "Gate repair for Maria Lopez on {$when} was cancelled."], AppointmentPushCopy::for(AppointmentNotifier::TYPE_CANCELLED, $job, $this->pro));
        $this->assertSame(['Appointment cancelled', "Your Gate repair appointment on {$when} was cancelled."], AppointmentPushCopy::for(AppointmentNotifier::TYPE_CANCELLED, $job, $this->customer));
        $this->assertSame(['Job moved', "Gate repair for Maria Lopez is now {$when}."], AppointmentPushCopy::for(AppointmentNotifier::TYPE_RESCHEDULED, $job, $this->pro));

        // A request with no day yet reads whole, not "Gate repair on  can't go ahead."
        $job->scheduled_at = null;
        $this->assertSame(['Appointment not going ahead', "Your Gate repair appointment won't go ahead."], AppointmentPushCopy::for(AppointmentNotifier::TYPE_BOOKING_DECLINED, $job, $this->customer));
    }

    /** The pro who moved a job from the web was emailed, texted and pushed about their own move. */
    public function test_a_pro_who_moves_a_job_is_not_told_about_it(): void
    {
        resolve(AppointmentNotifier::class)->notifyRescheduled($this->reloaded($this->appointment), except: $this->pro);

        Mail::assertQueued(AppointmentNotificationMail::class, fn (AppointmentNotificationMail $mail): bool => $mail->user->is($this->customer) && $mail->type === 'rescheduled');
        Mail::assertNotQueued(AppointmentNotificationMail::class, fn (AppointmentNotificationMail $mail) => $mail->user->is($this->pro));
    }

    /** A pro putting their own customer on their calendar sent "Admin Booking" with that customer's details to the team. */
    public function test_a_job_the_pro_books_for_themselves_does_not_email_the_team(): void
    {
        config(['mail.admin_recipients' => ['team@example.test']]);
        $own = Appointment::create([
            'company_id' => $this->appointment->company_id, 'user_id' => $this->pro->id, 'status' => 'scheduled',
            'scheduled_at' => now()->addDays(3), 'service_title' => 'Fence stain',
        ]);

        resolve(AppointmentNotifier::class)->notifyNewService($this->reloaded($own), except: $this->pro);
        Mail::assertNotQueued(AdminAppointmentScheduledMail::class);
        Mail::assertNotSent(AdminAppointmentScheduledMail::class);

        resolve(AppointmentNotifier::class)->notifyNewService($this->reloaded($this->appointment));
        $this->assertTrue($this->queuedMail(AdminAppointmentScheduledMail::class)->isNotEmpty() || Mail::sent(AdminAppointmentScheduledMail::class)->isNotEmpty(), 'a customer booking still reaches the team');
    }

    /** A pro who cancels their own job was emailed about it as if someone else had. */
    public function test_a_pro_who_cancels_is_not_emailed_about_it(): void
    {
        resolve(CancelAppointmentAction::class)->execute($this->appointment->id, $this->pro);

        Mail::assertQueued(AppointmentNotificationMail::class, fn (AppointmentNotificationMail $mail) => $mail->user->is($this->customer));
        Mail::assertNotQueued(AppointmentNotificationMail::class, fn (AppointmentNotificationMail $mail) => $mail->user->is($this->pro));
    }

    private function mailTo(User $user): AppointmentNotificationMail
    {
        $sent = null;
        Mail::assertQueued(AppointmentNotificationMail::class, function (AppointmentNotificationMail $mail) use ($user, &$sent): bool {
            if ($mail->user->is($user)) {
                $sent = $mail;
            }

            return $mail->user->is($user);
        });
        $this->assertInstanceOf(AppointmentNotificationMail::class, $sent);

        return $sent;
    }
}
