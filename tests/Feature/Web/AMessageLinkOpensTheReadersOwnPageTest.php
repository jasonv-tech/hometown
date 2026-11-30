<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Mail\ChatMessageUnreadMail;
use App\Models\Appointment;
use App\Models\ChatMessage;
use App\Models\ChatParticipant;
use App\Models\ChatThread;
use App\Models\Company;
use App\Models\Notification;
use App\Models\User;
use App\Support\Timezone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Override;
use Tests\TestCase;

/**
 * The "you have an unread message" email sent a pro to the customer's chat,
 * which turned them away, and the bell listed chat messages with no link.
 */
final class AMessageLinkOpensTheReadersOwnPageTest extends TestCase
{
    use RefreshDatabase;

    private User $pro;

    private User $customer;

    private ChatThread $thread;

    private Appointment $appointment;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Bus::fake();
        $this->pro = User::factory()->create(['first_name' => 'Dana', 'is_contractor' => true, 'active_profile' => 'contractor']);
        $company = Company::create(['owner_id' => $this->pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $this->customer = User::factory()->create(['first_name' => 'Maria']);
        $this->appointment = Appointment::create([
            'company_id' => $company->id, 'user_id' => $this->customer->id, 'status' => 'scheduled',
            'scheduled_at' => now()->addDay(), 'service_title' => 'Gate repair',
        ]);
        // Opened the way OpenAppointmentThreadAction opens it: tied to the appointment as its origin.
        $this->thread = $this->appointment->thread()->create(['is_ai_chat' => false, 'appointment_id' => $this->appointment->id]);
        foreach ([$this->pro, $this->customer] as $person) {
            ChatParticipant::create(['thread_id' => $this->thread->id, 'user_id' => $person->id]);
        }
    }

    public function test_each_reader_is_sent_to_their_own_page(): void
    {
        $toPro = ChatMessage::create(['thread_id' => $this->thread->id, 'user_id' => $this->customer->id, 'role' => 'user', 'content' => 'Can you come Friday?']);
        $toCustomer = ChatMessage::create(['thread_id' => $this->thread->id, 'user_id' => $this->pro->id, 'role' => 'user', 'content' => 'Friday works.']);

        $proMail = new ChatMessageUnreadMail($this->pro, $this->customer, $toPro)->render();
        $this->assertStringContainsString(url('/portal/contractor/messages?thread='.$this->thread->id), $proMail);
        $this->assertStringContainsString('Gate repair', $proMail);
        $this->assertStringNotContainsString('/portal/chat/', $proMail);

        $customerMail = new ChatMessageUnreadMail($this->customer, $this->pro, $toCustomer)->render();
        $this->assertStringContainsString(url('/portal/client/appointments/'.$this->appointment->id), $customerMail);

        $bell = $this->actingAs($this->pro)->getJson('/portal/api/notifications')->assertOk();
        $this->assertSame(url('/portal/contractor/messages?thread='.$this->thread->id), $bell->json('notifications.0.url'));
    }

    /** The bell and the email said "Dana Whitfield", the notices page the business: the customer booked the business. */
    public function test_a_pros_message_is_signed_by_the_business_everywhere(): void
    {
        $toCustomer = ChatMessage::create(['thread_id' => $this->thread->id, 'user_id' => $this->pro->id, 'role' => 'user', 'content' => 'Friday works.']);
        Notification::create([
            'sender_id' => $this->pro->id, 'receiver_id' => $this->customer->id, 'type' => 'chat_message_received', 'notifiable_type' => 'chat_message',
            'notifiable_id' => $toCustomer->id, 'message' => 'Friday works.', 'is_read' => false, 'sent_at' => now(),
        ]);

        $bell = $this->actingAs($this->customer)->getJson('/portal/api/notifications')->assertOk();
        $this->assertSame('New message from Whitfield Fence & Deck', $bell->json('notifications.0.title'));
        $this->assertSame('Whitfield Fence & Deck sent you a message', new ChatMessageUnreadMail($this->customer, $this->pro, $toCustomer)->envelope()->subject);
        $list = $this->viewed($this->actingAs($this->customer)->get('/portal/client/notifications')->assertOk(), 'notifications');
        $this->assertSame('Whitfield Fence & Deck · Gate repair', data_get($list->first(), 'title'));
    }

    /** The bell asked the roles table once per row to learn whether a customer was on the team. */
    public function test_a_page_of_links_asks_about_the_reader_once(): void
    {
        foreach (range(1, 6) as $i) {
            Notification::create([
                'receiver_id' => $this->customer->id, 'type' => 'appointment', 'notifiable_type' => 'appointment',
                'notifiable_id' => $this->appointment->id, 'message' => "Update {$i}", 'is_read' => false, 'sent_at' => now(),
            ]);
        }

        DB::enableQueryLog();
        $bell = $this->actingAs($this->customer)->getJson('/portal/api/notifications')->assertOk();
        $roleQueries = collect(DB::getQueryLog())->filter(fn (array $q): bool => str_contains($q['query'], 'user_roles'));

        $this->assertSame(url('/portal/client/appointments/'.$this->appointment->id), $bell->json('notifications.0.url'));
        $this->assertLessThanOrEqual(1, $roleQueries->count());
    }

    /** Fourteen notifications all titled "Homie" could not be told apart: each names the job it is about. */
    public function test_the_customers_notifications_name_the_job(): void
    {
        $reply = ChatMessage::create(['thread_id' => $this->thread->id, 'user_id' => null, 'role' => 'assistant', 'content' => 'Friday at 9 works.']);
        Notification::create([
            'receiver_id' => $this->customer->id, 'type' => 'chat_message_received', 'notifiable_type' => 'chat_message',
            'notifiable_id' => $reply->id, 'message' => 'Friday at 9 works.', 'is_read' => false, 'sent_at' => now(),
        ]);

        $list = $this->viewed($this->actingAs($this->customer)->get('/portal/client/notifications')->assertOk(), 'notifications');

        $this->assertSame('Homie · Gate repair', data_get($list->first(), 'title'));
    }

    /** "about Gate repair on Oct 2 on Oct 1 at 3:00 PM CT", and "about Hometown Workforce" when there was no job: one date, and only a job's. */
    public function test_the_reminder_says_once_when_and_about_what(): void
    {
        $this->travelTo(Date::parse('2026-10-01 15:00', Timezone::BUSINESS));
        $this->appointment->forceFill(['scheduled_at' => Date::parse('2026-10-02 10:00', Timezone::BUSINESS)->utc()])->save();
        $message = ChatMessage::create(['thread_id' => $this->thread->id, 'user_id' => $this->customer->id, 'role' => 'user', 'content' => 'Can you come Friday?']);

        $html = $this->asRead(new ChatMessageUnreadMail($this->pro, $this->customer, $message)->render());
        $this->assertStringContainsString('sent you a message about your <strong>Gate repair</strong> job on Fri, Oct 2, 2026. You haven’t read it yet.', $html);

        $loose = ChatThread::create(['is_ai_chat' => false]);
        $elsewhere = ChatMessage::create(['thread_id' => $loose->id, 'user_id' => $this->customer->id, 'role' => 'user', 'content' => 'Hello']);
        $html = $this->asRead(new ChatMessageUnreadMail($this->pro, $this->customer, $elsewhere)->render());
        $this->assertStringContainsString('</strong> sent you a message on Thu, Oct 1, 2026 at 3:00 PM CT. You haven’t read it yet.', $html);
    }

    /** Every answer from Homie in the customer's own chat became a notification and, two hours later, an email. */
    public function test_homie_answering_in_the_customers_chat_is_not_a_notification(): void
    {
        $chat = ChatThread::create(['is_ai_chat' => true]);
        ChatParticipant::create(['thread_id' => $chat->id, 'user_id' => $this->customer->id]);

        ChatMessage::create(['thread_id' => $chat->id, 'user_id' => null, 'role' => 'assistant', 'content' => 'A fence repair like that runs $237 to $355.']);

        $this->assertSame(0, Notification::where('receiver_id', $this->customer->id)->count());
    }

    /**
     * The customer reads the pro's messages on the appointment page, and the pro
     * in the inbox; neither marked anything read, so both were emailed about
     * messages they had already read, and the bell never cleared.
     */
    public function test_reading_the_conversation_where_it_is_shown_clears_the_bell(): void
    {
        ChatMessage::create(['thread_id' => $this->thread->id, 'user_id' => $this->pro->id, 'role' => 'user', 'content' => 'Friday works.']);
        ChatMessage::create(['thread_id' => $this->thread->id, 'user_id' => $this->customer->id, 'role' => 'user', 'content' => 'Great, see you then.']);
        $bells = fn (User $reader): int => Notification::where('receiver_id', $reader->id)->where('is_read', false)->count();
        $this->assertSame([1, 1], [$bells($this->customer), $bells($this->pro)]);

        $this->actingAs($this->customer)->get('/portal/client/appointments/'.$this->appointment->id)->assertOk();
        $this->actingAs($this->pro)->getJson('/portal/contractor/messages/'.$this->thread->id.'/get')->assertOk();

        $this->assertSame([0, 0], [$bells($this->customer), $bells($this->pro)]);
        $this->assertSame(1, ChatThread::where('appointment_id', $this->appointment->id)->count(), 'the page read the same conversation');
    }

    /** The old messages page showed "No conversations yet" beside the open thread; its address now leads to the thread's home. */
    public function test_the_old_messages_address_leads_to_the_conversation(): void
    {
        // Not permanent: where it goes depends on who opens it, and a browser keeps a 301 for everyone on it.
        $this->actingAs($this->customer)->get('/portal/client/messages/'.$this->thread->id)
            ->assertStatus(302)->assertRedirect(url('/portal/client/appointments/'.$this->appointment->id));
        $this->actingAs($this->customer)->get('/portal/client/messages')->assertStatus(302)->assertRedirect(url('/portal/chat'));

        $stranger = ChatThread::create(['is_ai_chat' => false]);
        $this->actingAs($this->customer)->get('/portal/client/messages/'.$stranger->id)->assertRedirect(url('/portal/chat'));
    }
}
