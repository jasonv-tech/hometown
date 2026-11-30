<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Actions\Messaging\HandleInboundTextAction;
use App\Actions\Messaging\RelayOutboundTextAction;
use App\Actions\Messaging\SetHomieAnsweringAction;
use App\Jobs\ChatMessageUnreadReminderJob;
use App\Jobs\GenerateAiReply;
use App\Mail\ChatMessageUnreadMail;
use App\Models\Appointment;
use App\Models\AppPhoneSetting;
use App\Models\ChatMessage;
use App\Models\ChatParticipant;
use App\Models\ChatRead;
use App\Models\ChatThread;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Notification;
use App\Models\SmsOptOut;
use App\Models\User;
use App\Notifications\AppointmentNotifier;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Feature\Web\Concerns\TalksByText;
use Tests\TestCase;

/**
 * A pro who works from the web hears every text nobody answers for them, is told when a reply did not go, and can hand
 * the conversation back to Homie. More in docs/internal/audit/TextsReachTheProOnTheWebTest.md.
 */
final class TextsReachTheProOnTheWebTest extends TestCase
{
    use RefreshDatabase;
    use TalksByText;

    private User $pro;

    private Company $company;

    private Customer $crm;

    private ChatThread $thread;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.telnyx.api_key' => 'test-key', 'services.telnyx.default_from' => '+16015550999']);
        Bus::fake([GenerateAiReply::class, ChatMessageUnreadReminderJob::class]);

        $this->pro = User::factory()->create(['first_name' => 'Dana', 'is_contractor' => true, 'active_profile' => 'contractor']);
        $this->pro->forceFill(['app_tier2_active' => true])->save();
        $this->company = Company::create(['owner_id' => $this->pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $this->crm = Customer::create(['company_id' => $this->company->id, 'first_name' => 'Jane', 'last_name' => 'Porter', 'phone_e164' => '+16015550147', 'source' => 'sms', 'sms_opt_in' => true]);
        $this->thread = $this->textConversation('+16015550147', $this->crm->id);
    }

    public function test_a_text_that_does_not_go_is_not_saved_and_homie_keeps_answering(): void
    {
        // Telnyx refuses every send in tests unless a test lets it through.
        $this->actingAs($this->pro)->postJson("/portal/contractor/messages/{$this->thread->id}/send", ['message' => 'I’ll be there at 9.'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'The text didn’t go through. Try again in a minute, or call Jane Porter at (601) 555-0147.');

        $this->assertSame(0, ChatMessage::where('thread_id', $this->thread->id)->where('role', 'contractor')->count());
        $this->assertTrue((bool) $this->thread->refresh()->is_ai_active);
        $this->assertNull($this->thread->refresh()->getMeta('ai_manual_off'));
    }

    public function test_a_customer_who_turned_texts_off_is_not_texted(): void
    {
        $this->texted('STOP');
        $this->letTelnyxSend();

        $this->actingAs($this->pro)->postJson("/portal/contractor/messages/{$this->thread->id}/send", ['message' => 'Still on for Tuesday?'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Jane Porter turned off texts from your line, so this can’t be sent. Call them at (601) 555-0147.');

        $this->assertSame([], $this->telnyxRequests);
        $threads = $this->viewed($this->actingAs($this->pro)->get('/portal/contractor/messages'), 'threads');
        $this->assertSame([true, false], [data_get($threads, '0.texts_off'), data_get($threads, '0.ai_answering')]);
    }

    /**
     * Some conversations never saved the customer's number or the line as
     * metas. Read from the metas alone, their STOP was missed: the pro's reply
     * went out, and the lists showed texts on. The conversation's key has both.
     */
    public function test_a_stop_holds_for_a_conversation_that_never_saved_its_numbers(): void
    {
        $this->thread->metas()->whereIn('key', ['sms_customer_phone', 'sms_business_number'])->delete();
        $this->texted('STOP');
        $this->letTelnyxSend();

        $this->actingAs($this->pro)->postJson("/portal/contractor/messages/{$this->thread->id}/send", ['message' => 'Still on for Tuesday?'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Jane Porter turned off texts from your line, so this can’t be sent. Call them at (601) 555-0147.');
        $this->assertNull(resolve(RelayOutboundTextAction::class)->execute($this->reloaded($this->thread), 'Your fence is booked.'));
        $this->assertSame([], $this->telnyxRequests);

        $threads = $this->viewed($this->actingAs($this->pro)->get('/portal/contractor/messages'), 'threads');
        $this->assertTrue(data_get($threads, '0.texts_off'));
        $job = Appointment::create(['company_id' => $this->company->id, 'user_id' => $this->pro->id, 'customer_id' => $this->crm->id, 'status' => 'scheduled', 'service_title' => 'Gate repair', 'scheduled_at' => now()->addDay()]);
        $this->thread->forceFill(['appointment_id' => $job->id])->save();
        $this->assertTrue(resolve(AppointmentNotifier::class)->reach([$job])[$job->id]['texts_off'] ?? false);

        // The panel knows it too: its dialogs promised the team a text that never went out.
        $admin = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($admin)->get("/dashboard/v2/appointments/{$job->id}")
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('customer_without_account.texts_off', true));
        $this->actingAs($admin)->get('/dashboard/v2/appointments')
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('appointments.data', fn (mixed $rows): bool => data_get(collect($this->arr($rows))->firstWhere('id', $job->id), 'texts_off') === true));
    }

    /** The job page, Jobs and the calendar said to call; the home page and the daily brief did not. */
    public function test_a_stop_shows_on_the_home_page_and_the_daily_brief_too(): void
    {
        $this->pro->forceFill([
            'contractor_status' => User::CONTRACTOR_STATUS_APPROVED, 'email_verified_at' => now(),
            'contractor_verification_status' => User::CONTRACTOR_VERIFICATION_STATUS_VERIFIED,
        ])->save();
        $this->pro->onboardingProgress()->forceCreate(['user_id' => $this->pro->id, 'profile_type' => 'contractor', 'is_completed' => true]);
        $job = Appointment::create(['company_id' => $this->company->id, 'user_id' => $this->pro->id, 'customer_id' => $this->crm->id, 'status' => 'scheduled', 'service_title' => 'Gate repair', 'scheduled_at' => now()->addDay()]);
        $this->thread->forceFill(['appointment_id' => $job->id])->save();
        $this->texted('STOP');

        $home = $this->actingAs($this->pro)->get('/portal/contractor')->viewData('upcomingAppointments');
        $this->assertTrue(data_get(collect($this->arr($home))->firstWhere('id', $job->id), 'texts_off'));
        $brief = $this->actingAs($this->pro)->get('/portal/contractor/daily-briefing')->viewData('upcomingAppointments');
        $this->assertTrue(data_get(collect($this->arr($brief))->firstWhere('id', $job->id), 'texts_off'));
    }

    /**
     * A customer the pro adds by hand has sms_opt_in off, as every new record
     * does: it is consent to marketing, not a STOP. Read as one, nobody could
     * text them and Homie never answered them.
     */
    public function test_a_customer_the_pro_added_by_hand_can_be_texted(): void
    {
        $this->crm->update(['source' => 'quick_schedule', 'sms_opt_in' => false]);
        $this->letTelnyxSend();

        // Homie answers them, and the pro can write to them.
        $threads = $this->viewed($this->actingAs($this->pro)->get('/portal/contractor/messages'), 'threads');
        $this->assertSame([false, true], [data_get($threads, '0.texts_off'), data_get($threads, '0.ai_answering')]);
        $this->actingAs($this->pro)->postJson("/portal/contractor/messages/{$this->thread->id}/send", ['message' => 'Still on for Tuesday?'])
            ->assertOk();
        $this->assertCount(1, $this->telnyxRequests);
    }

    public function test_start_turns_texts_back_on_for_that_line_only(): void
    {
        $this->texted('STOP');
        $this->assertTrue(SmsOptOut::covers('+16015550147', '+16015550100'));
        $this->assertFalse(SmsOptOut::covers('+16015550147', '+16015550200'), 'another pro’s line was not told STOP');

        $this->texted('START');
        $this->assertFalse(SmsOptOut::covers('+16015550147', '+16015550100'));
    }

    public function test_the_pro_hands_the_conversation_back_and_homie_answers_the_waiting_text(): void
    {
        resolve(SetHomieAnsweringAction::class)->execute($this->thread, false);
        $this->said($this->thread, 'user', 'Can you come Thursday instead?', '10 minutes');

        $this->actingAs($this->pro)->postJson("/portal/contractor/messages/{$this->thread->id}/homie", ['answering' => true])
            ->assertOk()->assertJsonPath('ai_answering', true);

        $this->assertNull($this->thread->refresh()->getMeta('ai_manual_off'));
        Bus::assertDispatched(GenerateAiReply::class, 1);
    }

    public function test_handing_back_does_not_answer_a_text_from_days_ago(): void
    {
        resolve(SetHomieAnsweringAction::class)->execute($this->thread, false);
        $this->said($this->thread, 'user', 'Thanks!', '3 days');

        $this->actingAs($this->pro)->postJson("/portal/contractor/messages/{$this->thread->id}/homie", ['answering' => true])->assertOk();

        Bus::assertNotDispatched(GenerateAiReply::class);
    }

    public function test_a_text_nobody_answers_reaches_the_pros_bell_and_the_reminder(): void
    {
        resolve(SetHomieAnsweringAction::class)->execute($this->thread, false);

        resolve(HandleInboundTextAction::class)->execute('+16015550147', '+16015550100', 'Can you come Thursday instead?');

        Bus::assertNotDispatched(GenerateAiReply::class);
        Bus::assertDispatched(ChatMessageUnreadReminderJob::class, 1);
        $bell = $this->actingAs($this->pro)->getJson('/portal/api/notifications')->assertOk()->json('notifications.0');
        $this->assertSame('New text from Jane Porter', data_get($bell, 'title'));
        $this->assertSame('Can you come Thursday instead?', data_get($bell, 'message'));
        $this->assertStringEndsWith("/portal/contractor/messages?thread={$this->thread->id}", Typed::string(data_get($bell, 'url')));
    }

    public function test_a_text_homie_answers_does_not_ring_the_bell(): void
    {
        resolve(HandleInboundTextAction::class)->execute('+16015550147', '+16015550100', 'Is Tuesday open?');

        Bus::assertDispatched(GenerateAiReply::class, 1);
        $this->assertSame(0, Notification::where('receiver_id', $this->pro->id)->count());
    }

    public function test_the_reminder_email_says_who_texted(): void
    {
        $text = $this->said($this->thread, 'user', 'Can you come Thursday instead?');

        $mail = new ChatMessageUnreadMail($this->pro, null, $text);

        $this->assertSame('Jane Porter texted your line', $mail->envelope()->subject);
        $this->assertStringContainsString('<strong>Jane Porter</strong> texted your line on ', $mail->render());
    }

    public function test_no_reminder_email_for_someone_who_turned_email_off(): void
    {
        Mail::fake();
        $this->pro->forceFill(['email_notifications' => false])->save();
        $note = Notification::create([
            'receiver_id' => $this->pro->id, 'notifiable_type' => 'chat_message', 'notifiable_id' => $this->said($this->thread, 'user', 'Hello?')->id,
            'type' => 'chat_message_received', 'message' => 'Hello?', 'is_read' => false, 'sent_at' => now(),
        ]);

        new ChatMessageUnreadReminderJob($note->id)->handle();

        Mail::assertNothingOutgoing();
    }

    public function test_cancel_to_a_reminder_stays_in_the_conversation_and_the_pro_is_told(): void
    {
        AppPhoneSetting::create(['user_id' => $this->pro->id, 'telnyx_number' => '+16015550100', 'status' => 'active']);
        $job = Appointment::create([
            'company_id' => $this->company->id, 'user_id' => $this->pro->id, 'customer_id' => $this->crm->id,
            'status' => 'scheduled', 'scheduled_at' => now()->addDays(3)->setTime(15, 0), 'service_title' => 'Gate repair',
        ]);

        $this->postJson('/api/webhooks/telnyx', ['data' => [
            'event_type' => 'message.received',
            'payload' => ['id' => 'in_1', 'from' => ['phone_number' => '+16015550147'], 'to' => [['phone_number' => '+16015550100']], 'text' => 'Cancel'],
        ]])->assertOk();

        $this->assertTrue(SmsOptOut::covers('+16015550147', '+16015550100'), 'the carrier word still turns texts off');
        Bus::assertNotDispatched(GenerateAiReply::class);
        $kept = ChatMessage::where('thread_id', $this->thread->id)->latest('id')->first();
        $this->assertNotNull($kept, 'the STOP is kept in the conversation');
        $this->assertSame(['Cancel', 'opt_out'], [$kept->content, $kept->metadata['keyword'] ?? null]);
        $this->assertNotNull($job->refresh()->getMeta('texts_off_at'));
        $day = $job->scheduled_at?->copy()->setTimezone('America/Chicago')->format('D, M j');
        $this->assertSame(
            "Jane Porter replied “Cancel”, so texts to them are off. If it’s about their Gate repair job on {$day}, call them.",
            Notification::where('receiver_id', $this->pro->id)->sole()->message,
        );
        // Titled by what happened: "New text from Jane Porter" read as a message to answer.
        $this->assertSame('Jane Porter turned off texts', $this->actingAs($this->pro)->getJson('/portal/api/notifications')->json('notifications.0.title'));

        // The job says to call them, wherever the pro looks at it, and the email says it in its subject, now.
        $row = collect($this->arr($this->actingAs($this->pro)->getJson('/portal/contractor/projects')->json('projects')))->firstWhere('id', $job->id);
        $this->assertTrue(data_get($row, 'customer.texts_off'));
        $this->assertFalse(data_get($row, 'customer.reachable'));
        $calendar = collect($this->arr($this->actingAs($this->pro)->get('/portal/contractor/calendar')->assertOk()->viewData('jobs')))->firstWhere('id', $job->id);
        $this->assertTrue(data_get($calendar, 'texts_off'));
        Bus::assertDispatched(ChatMessageUnreadReminderJob::class, fn (ChatMessageUnreadReminderJob $reminder): bool => $reminder->delay === null);
        $this->assertTheEmailSaysTextsAreOff($kept, $job);

        // START turns texts back on, and the job loses the mark.
        $this->postJson('/api/webhooks/telnyx', ['data' => [
            'event_type' => 'message.received',
            'payload' => ['id' => 'in_2', 'from' => ['phone_number' => '+16015550147'], 'to' => [['phone_number' => '+16015550100']], 'text' => 'START'],
        ]])->assertOk();
        $row = collect($this->arr($this->actingAs($this->pro)->getJson('/portal/contractor/projects')->json('projects')))->firstWhere('id', $job->id);
        $this->assertFalse(data_get($row, 'customer.texts_off'));
        $this->assertNull($job->refresh()->getMeta('texts_off_at'));
    }

    /** A number the conversation never kept came back empty, and matched a job saved without one. */
    public function test_a_stop_from_a_number_nobody_kept_names_no_job(): void
    {
        Appointment::create([
            'company_id' => $this->company->id, 'user_id' => $this->pro->id, 'contact_phone' => '',
            'status' => 'scheduled', 'scheduled_at' => now()->addDays(3)->setTime(15, 0), 'service_title' => 'Deck staining',
        ]);
        $thread = ChatThread::create(['origin_type' => 'sms', 'is_ai_chat' => true, 'session_id' => 'sms-legacy-7']);
        $thread->setMeta('sms_contractor_user_id', (string) $this->pro->id);

        $stop = ChatMessage::create(['thread_id' => $thread->id, 'role' => 'user', 'content' => 'STOP', 'metadata' => ['channel' => 'sms', 'keyword' => 'opt_out']]);

        $html = $this->asRead(new ChatMessageUnreadMail($this->pro, null, $stop)->render());

        $this->assertStringNotContainsString('Deck staining', $html);
        $this->assertStringContainsString('Call them if you need to reach them about a job.', $html);
        $this->assertStringContainsString('Open the conversation', $html);
    }

    /** Known only by their number, they were named by it and given it again: "Call them at (601) 555-0199." */
    public function test_a_stop_from_someone_known_by_their_number_gives_it_once(): void
    {
        $thread = ChatThread::create(['origin_type' => 'sms', 'is_ai_chat' => true, 'session_id' => 'sms:+16015550199|+16015550100']);
        $thread->setMeta('sms_contractor_user_id', (string) $this->pro->id);
        $thread->setMeta('sms_customer_phone', '+16015550199');

        $stop = ChatMessage::create(['thread_id' => $thread->id, 'role' => 'user', 'content' => 'STOP', 'metadata' => ['channel' => 'sms', 'keyword' => 'opt_out']]);

        $html = $this->asRead(new ChatMessageUnreadMail($this->pro, null, $stop)->render());

        $this->assertStringContainsString('Texts to (601) 555-0199 are off. Call them instead.', $html);
        $this->assertStringNotContainsString('Call them at (601) 555-0199', $html);
    }

    public function test_the_inbox_puts_the_last_message_first_and_marks_what_is_unread(): void
    {
        $older = $this->thread;
        $newer = $this->textConversation('+16015550188', null);
        $this->said($newer, 'user', 'Do you do decks?', '2 days');
        ChatRead::create(['thread_id' => $newer->id, 'user_id' => $this->pro->id, 'read_at' => now()->subDay()]);
        $this->said($older, 'user', 'Gate is stuck again', '5 minutes');

        $threads = $this->viewed($this->actingAs($this->pro)->get('/portal/contractor/messages'), 'threads');
        $this->assertSame([[$older->id, true], [$newer->id, false]], $threads->map(fn (mixed $t): array => [data_get($t, 'id'), data_get($t, 'unread')])->all());

        $this->actingAs($this->pro)->getJson("/portal/contractor/messages/{$older->id}/get")->assertOk();
        $threads = $this->viewed($this->actingAs($this->pro)->get('/portal/contractor/messages'), 'threads');
        $this->assertFalse(data_get($threads, '0.unread'), 'opening a conversation reads it');
    }

    /** A conversation opened when the customer looked at their job, with nothing in it, sat above texts waiting for an answer. */
    public function test_a_conversation_nobody_has_written_in_goes_last(): void
    {
        $this->said($this->thread, 'user', 'Gate is stuck again', '3 hours');
        $empty = $this->textConversation('+16015550188', null);

        $threads = $this->viewed($this->actingAs($this->pro)->get('/portal/contractor/messages'), 'threads');

        $this->assertSame([$this->thread->id, $empty->id], $threads->pluck('id')->all());
    }

    public function test_opening_a_conversation_clears_its_bell(): void
    {
        $note = Notification::create([
            'receiver_id' => $this->pro->id, 'notifiable_type' => 'chat_message', 'notifiable_id' => $this->said($this->thread, 'user', 'Hello?')->id,
            'type' => 'chat_message_received', 'message' => 'Hello?', 'is_read' => false, 'sent_at' => now(),
        ]);

        $this->actingAs($this->pro)->getJson("/portal/contractor/messages/{$this->thread->id}/get")->assertOk();

        $this->assertTrue($note->refresh()->is_read);
    }

    public function test_older_conversations_load_on_request_and_a_link_opens_one_of_them(): void
    {
        foreach (range(1, 50) as $i) {
            $this->said($this->textConversation('+1601555'.str_pad((string) (2000 + $i), 4, '0', STR_PAD_LEFT), null), 'user', "Hi {$i}", "{$i} minutes");
        }

        $this->said($this->thread, 'user', 'The oldest', '2 days');

        $page = $this->actingAs($this->pro)->get('/portal/contractor/messages');
        $this->assertCount(50, $this->arr($page->viewData('threads')));
        $this->assertTrue($page->viewData('hasMore'));

        $older = $this->actingAs($this->pro)->getJson('/portal/contractor/messages/list?page=2')->assertOk();
        $this->assertSame([$this->thread->id], array_column($this->arr($older->json('threads')), 'id'));
        $this->assertFalse($older->json('has_more'));

        $linked = $this->viewed($this->actingAs($this->pro)->get("/portal/contractor/messages?thread={$this->thread->id}"), 'threads');
        $this->assertContains($this->thread->id, $this->arr($linked->pluck('id')->all()));
    }

    public function test_the_dashboard_counts_the_conversations_that_wait_for_the_pro(): void
    {
        // Homie answers this one.
        $this->said($this->thread, 'user', 'Is Tuesday open?');
        $this->assertSame(0, ChatThread::waitingFor($this->pro));

        // Nobody answers this one.
        $quiet = $this->textConversation('+16015550188', null, homie: false);
        $this->said($quiet, 'user', 'Hello?');
        // A customer with an account, answered by the pro.
        $customer = User::factory()->create();
        $portal = ChatThread::create(['is_ai_chat' => false]);
        ChatParticipant::create(['thread_id' => $portal->id, 'user_id' => $customer->id]);
        ChatParticipant::create(['thread_id' => $portal->id, 'user_id' => $this->pro->id]);
        $this->said($portal, 'user', 'When do you start?', '1 hour', $customer->id);
        $this->said($portal, 'user', 'Monday at 8.', '30 minutes', $this->pro->id);
        // STOP asks for no answer.
        $stopped = $this->textConversation('+16015550199', null, homie: false);
        $this->said($stopped, 'user', 'STOP')->forceFill(['metadata' => ['keyword' => 'opt_out']])->save();

        $this->assertSame(1, ChatThread::waitingFor($this->pro));
        $this->pro->onboardingProgress()->forceCreate(['user_id' => $this->pro->id, 'profile_type' => 'contractor', 'is_completed' => true]);
        $this->assertSame(1, data_get($this->actingAs($this->pro)->get('/portal/contractor')->assertOk()->viewData('crmData'), 'waiting_threads'));
    }
}
