<?php

declare(strict_types=1);

namespace Tests\Feature\Appointments;

use App\Actions\Account\DeleteAccountAction;
use App\Enums\CancellationReason;
use App\Jobs\DeliverNotificationJob;
use App\Jobs\SendQuietedCustomerText;
use App\Mail\AppointmentNotificationMail;
use App\Models\Appointment;
use App\Models\AppointmentHistory;
use App\Models\ChatThread;
use App\Models\Company;
use App\Models\DeviceToken;
use App\Models\Notification;
use App\Models\SmsConsent;
use App\Models\SmsMessage;
use App\Models\SmsOptOut;
use App\Models\User;
use App\Notifications\AppointmentNotifier;
use App\Notifications\Copy\AppointmentTextCopy;
use App\Notifications\PushNotifier;
use App\Support\Timezone;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Testing\Fakes\QueueFake;
use Tests\Feature\Appointments\Concerns\BooksJobsForNotices;
use Tests\TestCase;

/**
 * Who hears about a job, and from where. A job booked by text is filed under the pro's account (the customer has none),
 * so every email written for a customer went to the pro: "Your Gate repair appointment is scheduled... Whitfield will
 * contact you". More in docs/internal/audit/AppointmentNoticesReachTheRightPeopleTest.md.
 */
final class AppointmentNoticesReachTheRightPeopleTest extends TestCase
{
    use BooksJobsForNotices;
    use RefreshDatabase;

    private const string LINE = '+16015550100';

    private const string CUSTOMER_PHONE = '+16015550147';

    private User $pro;

    private Company $company;

    public function test_a_job_booked_by_text_sends_the_pro_their_own_email_and_nothing_written_for_a_customer(): void
    {
        $job = $this->bookedByText();

        $this->notices()->notifyNewService($this->reloaded($job));

        $this->assertSame(['new_service_booked'], $this->emailsTo($this->pro));
        // Homie booked it in the conversation and said so there.
        $this->assertSame(0, SmsMessage::where('to', self::CUSTOMER_PHONE)->count());
    }

    public function test_the_customer_who_booked_by_text_gets_the_reminder_from_the_pros_line(): void
    {
        $this->letTelnyxSend();
        $job = $this->bookedByText();

        $this->notices()->notifyDayBeforeReminder($this->reloaded($job));

        $text = SmsMessage::where('to', self::CUSTOMER_PHONE)->sole();
        $this->assertSame(self::LINE, $text->from);
        $this->assertStringContainsString('Whitfield Fence & Deck: A reminder that your Gate repair is tomorrow', (string) $text->body);
        // The pro reads what the customer was told, in the conversation.
        $this->assertSame(1, ChatThread::where('appointment_id', $job->id)->sole()->messages()->where('role', 'assistant')->count());
        // One reminder for the pro, theirs.
        $this->assertSame(['day_before_reminder'], $this->emailsTo($this->pro));
    }

    /** A customer who wrote in Spanish reads the day as Homie writes it, with one period after "p. m.". */
    public function test_a_customer_who_texts_in_spanish_gets_the_reminder_in_spanish(): void
    {
        $job = $this->bookedByText();
        ChatThread::where('appointment_id', $job->id)->sole()->setMeta('sms_language', 'es');

        $this->notices()->notifyDayBeforeReminder($this->reloaded($job));

        $this->assertSame(
            'Whitfield Fence & Deck: Te recordamos que tu cita de Gate repair es mañana, 29 de septiembre a las 2:00 p. m.',
            SmsMessage::where('to', self::CUSTOMER_PHONE)->sole()->body,
        );
    }

    /** "empieza en aproximadamente una hora (29 de septiembre a la 1:00 p. m.)" read as a translation, with the day it already is. */
    public function test_the_hour_before_reminder_in_spanish_gives_the_hour(): void
    {
        $job = $this->bookedByText();
        ChatThread::where('appointment_id', $job->id)->sole()->setMeta('sms_language', 'es');

        $this->notices()->notifyHourBeforeReminder($this->reloaded($job));

        $this->assertSame('Whitfield Fence & Deck: Tu cita de Gate repair empieza en una hora, a las 2:00 p. m.', SmsMessage::where('to', self::CUSTOMER_PHONE)->sole()->body);
    }

    public function test_a_customer_who_texted_stop_hears_nothing_more(): void
    {
        $job = $this->bookedByText();
        SmsOptOut::record(self::CUSTOMER_PHONE, self::LINE, true);

        $this->notices()->notifyCancelled($this->reloaded($job), $this->pro);

        $this->assertSame(0, SmsMessage::where('to', self::CUSTOMER_PHONE)->count());
        // Nor is it written into the conversation, where the pro would read it as a text the customer got.
        $this->assertSame(0, ChatThread::where('appointment_id', $job->id)->sole()->messages()->count());
    }

    /** sms_opt_in is off for everyone a pro adds by hand; only a STOP stops the texts. */
    public function test_a_customer_added_by_hand_still_hears_about_the_job(): void
    {
        $job = $this->bookedByText(['sms_opt_in' => false, 'source' => 'quick_schedule']);

        $this->notices()->notifyCancelled($this->reloaded($job), $this->pro);

        $this->assertStringContainsString('is cancelled', (string) SmsMessage::where('to', self::CUSTOMER_PHONE)->sole()->body);
    }

    public function test_the_pro_cancelling_a_text_booking_tells_the_customer(): void
    {
        $job = $this->bookedByText();

        $this->actingAs($this->pro)->postJson("/portal/contractor/projects/{$job->id}/status", ['status' => 'cancelled'])->assertOk();

        $this->assertSame(
            "Whitfield Fence & Deck: We cancelled your Gate repair on Sep 29, 2:00 PM. If you'd like a new time, reply to this text.",
            SmsMessage::where('to', self::CUSTOMER_PHONE)->sole()->body,
        );
        $this->assertSame([], $this->emailsTo($this->pro));
    }

    /**
     * From the pro's line, a cancellation said "is cancelled" whoever did it: the team's asked for a
     * reply that reaches the pro, and a visit that didn't happen read as cancelled after its day.
     */
    public function test_the_text_from_the_pros_line_says_who_called_it_off(): void
    {
        $byTheTeam = $this->bookedByText();
        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->post("/dashboard/v2/appointments/{$byTheTeam->id}/transition", ['status' => 'cancelled', 'reason' => 'Customer called us'])
            ->assertSessionHas('success');
        $this->assertSame(
            'Whitfield Fence & Deck: Hometown Workforce cancelled your Gate repair on Sep 29, 2:00 PM. To book again, call Hometown Workforce at (601) 385-1449.',
            SmsMessage::where('to', self::CUSTOMER_PHONE)->latest('id')->firstOrFail()->body,
        );

        $byThePro = $this->bookedByText(['phone_e164' => '+16015550199']);
        $byThePro->forceFill(['contact_phone' => '+16015550199', 'scheduled_at' => Date::parse('2026-09-24 14:00', Timezone::BUSINESS)->utc()])->save();
        $texts = ChatThread::where('appointment_id', $byThePro->id)->sole();
        $texts->forceFill(['session_id' => 'sms:+16015550199|'.self::LINE])->save();
        $texts->setMeta('sms_customer_phone', '+16015550199');
        $this->actingAs($this->pro)->postJson("/portal/contractor/projects/{$byThePro->id}/status", ['status' => 'cancelled'])->assertOk();
        $this->assertSame(
            "Whitfield Fence & Deck: Your Gate repair visit on Sep 24, 2:00 PM is off the calendar, since it didn't happen. If it did, reply to this text.",
            SmsMessage::where('to', '+16015550199')->sole()->body,
        );

        // When the Hometown team says it didn't happen, a reply would reach the pro: the text gives Hometown's number.
        $pastByTheTeam = $this->bookedByText(['phone_e164' => '+16015550188']);
        $pastByTheTeam->forceFill(['contact_phone' => '+16015550188', 'scheduled_at' => Date::parse('2026-09-24 14:00', Timezone::BUSINESS)->utc()])->save();
        $thread = ChatThread::where('appointment_id', $pastByTheTeam->id)->sole();
        $thread->forceFill(['session_id' => 'sms:+16015550188|'.self::LINE])->save();
        $thread->setMeta('sms_customer_phone', '+16015550188');
        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->post("/dashboard/v2/appointments/{$pastByTheTeam->id}/transition", ['status' => 'cancelled', 'reason' => 'The customer called: nobody came.'])
            ->assertSessionHas('success');
        $this->assertSame(
            "Whitfield Fence & Deck: Your Gate repair visit on Sep 24, 2:00 PM didn't happen, so Hometown Workforce took it off the calendar. If it did, call Hometown Workforce at (601) 385-1449.",
            SmsMessage::where('to', '+16015550188')->sole()->body,
        );
    }

    public function test_a_pro_who_closes_their_account_at_night_is_heard_of_in_the_morning(): void
    {
        Queue::fake();
        Date::setTestNow(Date::parse('2026-09-28 22:30', Timezone::BUSINESS));
        $job = $this->bookedByText();

        resolve(DeleteAccountAction::class)->execute($this->pro);

        $this->assertSame(0, SmsMessage::where('to', self::CUSTOMER_PHONE)->count());
        $queue = Queue::getFacadeRoot();
        $this->assertInstanceOf(QueueFake::class, $queue);
        $held = $queue->pushed(SendQuietedCustomerText::class, fn (SendQuietedCustomerText $text): bool => $text->appointmentId === $job->id)->sole();
        $this->assertInstanceOf(SendQuietedCustomerText::class, $held);
        // In the morning the business is deleted, and the text about it still goes.
        Date::setTestNow(Date::parse('2026-09-29 08:00', Timezone::BUSINESS));
        app()->call($held->handle(...));
        $this->assertSame(1, SmsMessage::where('to', self::CUSTOMER_PHONE)->count());
        $this->assertStringStartsWith('Whitfield Fence & Deck: We', Typed::string(SmsMessage::where('to', self::CUSTOMER_PHONE)->value('body')));
    }

    public function test_at_night_a_text_to_the_customer_waits_for_the_morning(): void
    {
        Queue::fake();
        Date::setTestNow(Date::parse('2026-09-28 22:30', Timezone::BUSINESS));
        $job = $this->bookedByText();

        $this->notices()->notifyRescheduled($this->reloaded($job));

        $this->assertSame(0, SmsMessage::where('to', self::CUSTOMER_PHONE)->count());
        Queue::assertPushed(SendQuietedCustomerText::class, fn (SendQuietedCustomerText $held): bool => $held->appointmentId === $job->id && $held->delay !== null);
    }

    public function test_a_declined_booking_tells_the_customer_too(): void
    {
        $job = $this->bookedOnline();
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)->post("/dashboard/v2/appointments/{$job->id}/transition", ['status' => 'declined', 'reason' => 'The pro is booked solid that week'])
            ->assertRedirect();

        $this->assertSame(['booking_declined'], $this->emailsTo($this->present($job->user)));
        $this->assertSame(['work_declined'], $this->emailsTo($this->pro));
        $email = new AppointmentNotificationMail('booking_declined', $this->reloaded($job), $this->present($job->user))->render();
        // The Hometown team declined it, so the email does not say the pro turned the customer away.
        $this->assertStringContainsString('We had to call off your Gate repair appointment with Whitfield Fence &amp; Deck', $email);
        $this->assertStringNotContainsString('can&#039;t take', $email);
        // The panel's reason is for the record, not for the customer.
        $this->assertStringNotContainsString('booked solid', $email);
        $proEmail = new AppointmentNotificationMail('work_declined', $this->reloaded($job), $this->pro)->render();
        $this->assertStringContainsString('Our team declined the Gate repair booking for', $proEmail);
    }

    /** The panel's cancel must not read as the pro's, and the pro is told the team did it. */
    public function test_a_booking_the_team_cancels_says_it_was_the_team(): void
    {
        $job = $this->bookedOnline();
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)->post("/dashboard/v2/appointments/{$job->id}/transition", ['status' => 'cancelled', 'reason' => 'Customer called, fixed it himself'])
            ->assertRedirect();

        $customerEmail = new AppointmentNotificationMail('cancelled', $this->reloaded($job), $this->present($job->user))->render();
        $this->assertStringContainsString('Our team cancelled your Gate repair appointment with Whitfield Fence &amp; Deck.', $customerEmail);
        $this->assertStringNotContainsString('reply to this email to reach', $customerEmail);
        $this->assertStringNotContainsString('fixed it himself', $customerEmail);
        $proEmail = new AppointmentNotificationMail('cancelled', $this->reloaded($job), $this->pro)->render();
        $this->assertStringContainsString('Our team cancelled the Gate repair job for', $proEmail);
    }

    public function test_accepting_a_job_confirms_it_to_the_customer(): void
    {
        $job = $this->bookedOnline();

        $this->actingAs($this->pro)->postJson("/portal/contractor/projects/{$job->id}/accept")->assertOk();

        $this->assertSame(['accepted'], $this->emailsTo($this->present($job->user)));
    }

    public function test_the_cancelled_email_says_who_called_it_off_and_goes_back_to_homie(): void
    {
        $job = $this->bookedOnline(['status' => 'cancelled', 'cancellation_reason' => 'account_deleted']);

        $email = new AppointmentNotificationMail('cancelled', $job, $this->present($job->user))->render();

        $this->assertStringContainsString('Whitfield Fence &amp; Deck closed their account, so your Gate repair appointment is off.', $email);
        $this->assertStringContainsString('/portal/chat?q=I%20need%20Gate%20repair.', $email);
        // Nobody is there to answer: never "reply to this email", even while the business's record still holds an address.
        $this->assertStringNotContainsString('reply to this email', $email);
        $this->assertStringContainsString('call us at', $email);
    }

    /**
     * A pro who closes their account takes their business with it (soft-deleted), and the notices go out after. The
     * customer read "Hometown Workforce closed their account", and the text from the pro's line asked for a reply
     * nobody would read.
     */
    public function test_a_pro_who_closes_their_account_is_still_named_and_their_line_asks_for_no_reply(): void
    {
        $online = $this->bookedOnline();
        $this->bookedByText();

        resolve(DeleteAccountAction::class)->execute($this->pro);

        $this->assertNotNull(Company::withTrashed()->find($this->company->id)?->deleted_at);
        $this->assertSame(
            'Whitfield Fence & Deck: We no longer take bookings through Hometown Workforce, so we cancelled your Gate repair on Sep 29, 2:00 PM. To find another pro, call Hometown Workforce at (601) 385-1449.',
            str_replace("'", '’', Typed::string(SmsMessage::where('to', self::CUSTOMER_PHONE)->latest('id')->value('body'))),
        );
        $closed = new AppointmentNotificationMail('cancelled', $this->reloaded($online), $this->present($online->user));
        $email = $closed->render();
        $this->assertStringContainsString('Whitfield Fence &amp; Deck closed their account, so your Gate repair appointment is off.', $email);
        // Nobody reads the closed business's inbox: a reply comes to the Hometown team.
        $this->assertSame([config('mail.support_address')], array_map(fn (mixed $to): mixed => data_get($to, 'address'), $closed->envelope()->replyTo));
        $this->assertStringContainsString('Homie can find you another pro.', $email);
        // Its button too: the business can't be booked again.
        $this->assertStringContainsString('Find another pro', $email);
        $this->assertStringNotContainsString('Book again', $email);
        $this->actingAs($this->present($online->user))->get("/portal/client/appointments/{$online->id}")
            ->assertOk()
            ->assertViewHas('appointment', fn (mixed $page): bool => str_starts_with(Typed::string(data_get($page, 'cancelled_note')), 'Whitfield Fence & Deck closed their account')
                && data_get($page, 'cancelled_next') === 'Homie can find you another pro.'
                && data_get($page, 'cancelled_action') === 'Find another pro');
    }

    public function test_a_past_job_the_pro_says_never_happened_is_told_that_way(): void
    {
        $job = $this->bookedOnline(['scheduled_at' => Date::parse('2026-09-21 14:00', Timezone::BUSINESS)->utc()]);

        $this->actingAs($this->pro)->postJson("/portal/contractor/projects/{$job->id}/status", ['status' => 'cancelled'])->assertOk();

        $this->assertSame(CancellationReason::ProSaysItDidNotHappen, $job->refresh()->cancellation_reason);
        $email = new AppointmentNotificationMail('cancelled', $this->reloaded($job), $this->present($job->user))->render();
        $this->assertStringContainsString('Whitfield Fence &amp; Deck told us your Gate repair visit didn’t happen, so it’s off the calendar.', $email);
    }

    /** The email said the visit was taken off the calendar; the bell, the push and the pro's text said it was cancelled. */
    public function test_a_visit_that_didnt_happen_is_never_titled_cancelled(): void
    {
        $pushes = new class
        {
            /** @var list<string> */
            public array $titles = [];

            /**
             * @param  array<string, mixed>  $tokens
             *
             * @phpcsSuppress SlevomatCodingStandard.Functions.UnusedParameter
             */
            public function send(array $tokens, string $title): void
            {
                $this->titles[] = $title;
            }
        };
        $this->app->instance(PushNotifier::class, $pushes);
        $job = $this->bookedOnline(['scheduled_at' => Date::parse('2026-09-28 08:00', Timezone::BUSINESS)->utc()]);
        DeviceToken::create(['user_id' => $job->user_id, 'fcm_token' => 'tok-jane', 'platform' => 'android']);
        $this->pro->forceFill(['sms_notifications' => true])->save();

        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->post("/dashboard/v2/appointments/{$job->id}/transition", ['status' => 'cancelled', 'reason' => 'Nobody came'])->assertRedirect();

        $this->assertSame(CancellationReason::TeamSaysItDidNotHappen, $job->refresh()->cancellation_reason);
        $this->assertSame(['Visit taken off the calendar'], $pushes->titles);
        $this->actingAs($this->present($job->user))->get('/portal/client/notifications')->assertOk()
            ->assertViewHas('notifications', fn (mixed $rows): bool => collect($this->arr($rows))->pluck('title')->all() === ['Off the calendar: Gate repair']);
        $proLine = Notification::where('receiver_id', $this->pro->id)->sole()->message;
        $this->assertStringContainsString('Gate repair for Jane Porter', (string) $proLine);
        $this->assertStringContainsString('didn’t happen, so it’s off your schedule', (string) $proLine);
        $this->assertStringNotContainsString('cancelled', (string) $proLine);
    }

    /** A job the pro calls off keeps who did it, from the portal and from the app alike, and the customer reads it. */
    public function test_a_job_the_pro_calls_off_says_the_pro_did(): void
    {
        $fromThePortal = $this->bookedOnline();
        $fromTheApp = $this->bookedOnline();

        $this->actingAs($this->pro)->postJson("/portal/contractor/projects/{$fromThePortal->id}/status", ['status' => 'cancelled'])->assertOk();
        $this->actingAs($this->pro, 'sanctum')->postJson("/api/appointments/{$fromTheApp->id}/cancel")->assertOk();

        $this->assertSame([CancellationReason::ProCancelled, CancellationReason::ProCancelled], [$fromThePortal->refresh()->cancellation_reason, $fromTheApp->refresh()->cancellation_reason]);
        $email = new AppointmentNotificationMail('cancelled', $this->reloaded($fromThePortal), $this->present($fromThePortal->user))->render();
        $this->assertStringContainsString('Whitfield Fence &amp; Deck cancelled your Gate repair appointment.', $email);
    }

    /** "Your Gate repair appointment was cancelled." left the customer asking whether they had done it. */
    public function test_the_customer_hears_who_called_it_off(): void
    {
        $job = $this->bookedOnline(['status' => 'cancelled', 'scheduled_at' => null]);
        $said = function (?CancellationReason $reason, string $language = 'en') use ($job): string {
            $job->forceFill(['cancellation_reason' => $reason])->save();
            $job->user?->forceFill(['language' => $language])->save();

            return AppointmentTextCopy::text(AppointmentNotifier::TYPE_CANCELLED, $this->reloaded($this->present($job)), $this->reloaded($this->present($job->user)));
        };

        $this->assertStringStartsWith('Hometown Workforce: Whitfield Fence & Deck cancelled your Gate repair appointment.', $said(CancellationReason::ProCancelled));
        $this->assertStringStartsWith('Hometown Workforce: Our team cancelled your Gate repair appointment with Whitfield Fence & Deck.', $said(CancellationReason::TeamCancelled));
        $this->assertStringStartsWith('Hometown Workforce: You cancelled your Gate repair appointment.', $said(CancellationReason::CustomerCancelled));
        $this->assertStringStartsWith('Hometown Workforce: Your Gate repair appointment was cancelled.', $said(CancellationReason::ConversationWentQuiet));
        // One from before reasons were kept names nobody: a customer who cancelled then left no reason either.
        $this->assertStringStartsWith('Hometown Workforce: Your Gate repair appointment was cancelled.', $said(null));
        $this->assertStringStartsWith('Hometown Workforce: Whitfield Fence & Deck canceló tu cita de Gate repair.', $said(CancellationReason::ProCancelled, 'es'));
        // The page says it too, before its Book again.
        $job->forceFill(['cancellation_reason' => CancellationReason::ProCancelled])->save();
        $page = $this->actingAs($this->reloaded($this->present($job->user)))->get("/portal/client/appointments/{$job->id}")->assertOk()->viewData('appointment');
        $this->assertSame('Whitfield Fence & Deck cancelled your Gate repair appointment.', data_get($page, 'cancelled_note'));
    }

    public function test_the_on_the_way_text_promises_no_arrival_time(): void
    {
        $job = $this->bookedOnline();
        SmsConsent::create(['user_id' => $job->user_id, 'phone_e164' => '+16015550188', 'consented_at' => now(), 'source' => 'web_account']);
        $job->user?->forceFill(['sms_notifications' => true, 'phone' => '+16015550188'])->save();

        $this->notices()->notifyEnRoute($this->reloaded($job));

        $body = SmsMessage::where('to', '+16015550188')->sole()->body;
        $this->assertStringContainsString('is on the way to you now', (string) $body);
        $this->assertStringNotContainsString('30 minutes', (string) $body);
    }

    public function test_the_work_started_email_gives_the_time_where_the_job_is(): void
    {
        $job = $this->bookedOnline(['status' => 'in_progress']);
        $started = AppointmentHistory::create(['appointment_id' => $job->id, 'status' => 'in_progress']);
        $started->forceFill(['created_at' => Date::parse('2026-09-28 15:05', 'UTC')])->save();

        $email = new AppointmentNotificationMail('work_started', $this->reloaded($job), $this->present($job->user))->render();

        $this->assertStringContainsString('10:05 AM', $email);
    }

    public function test_the_customers_inbox_lists_what_happened_to_the_job(): void
    {
        Queue::fake();
        $job = $this->bookedOnline(['status' => 'cancelled', 'cancellation_reason' => CancellationReason::ProCancelled]);

        $this->notices()->notifyCancelled($this->reloaded($job), $this->pro);

        $row = Notification::where('receiver_id', $job->user_id)->sole();
        $this->assertSame(['appointment', 'cancelled', Appointment::class, $job->id], [$row->type, $row->event, $row->notifiable_type, $row->notifiable_id]);
        // The day as the portal writes it, with its weekday; the text message keeps it short.
        $this->assertSame('Whitfield Fence & Deck cancelled your Gate repair appointment on Tue, Oct 6, 2:00 PM.', $row->message);
        // The push goes out once, from the notice itself, not again from the row.
        Queue::assertNotPushed(DeliverNotificationJob::class);
        $this->actingAs($this->present($job->user))->get('/portal/client/notifications')->assertOk()->assertSeeHtml('\\/portal\\/client\\/appointments\\/'.$job->id);
    }

    public function test_the_pros_reminder_promises_only_what_is_below(): void
    {
        $job = $this->bookedOnline();

        $email = new AppointmentNotificationMail('day_before_reminder', $this->reloaded($job), $this->pro)->render();

        $this->assertStringContainsString('Gate repair for Jane Porter.', $email);
        $this->assertStringNotContainsString('address and phone are below', $email);
    }
}
