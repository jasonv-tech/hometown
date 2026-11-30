<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\Appointment;
use App\Models\ChatMessage;
use App\Models\ChatParticipant;
use App\Models\ChatThread;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Override;
use Tests\TestCase;

/**
 * The contractor's messages page showed "SYSTEM EVENT: This chat was created
 * automatically..." as a conversation's last message, and a link to one
 * conversation answered 500: the page it rendered was never built.
 */
final class AContractorSeesWhatPeopleSaidTest extends TestCase
{
    use RefreshDatabase;

    private User $contractor;

    private ChatThread $thread;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->contractor = User::create([
            'first_name' => 'Dana', 'last_name' => 'Whitfield', 'email' => 'dana@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true,
            'is_contractor' => true, 'active_profile' => 'contractor',
        ]);
        Company::create(['owner_id' => $this->contractor->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $customer = User::create([
            'first_name' => 'Maria', 'last_name' => 'Lopez', 'email' => 'maria@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true,
        ]);

        $this->thread = ChatThread::create(['is_ai_chat' => false]);
        foreach ([$this->contractor, $customer] as $person) {
            ChatParticipant::create(['thread_id' => $this->thread->id, 'user_id' => $person->id]);
        }

        ChatMessage::create(['thread_id' => $this->thread->id, 'user_id' => $customer->id, 'role' => 'user', 'content' => 'Can you come Friday?']);
        $note = ChatMessage::create(['thread_id' => $this->thread->id, 'role' => 'system', 'content' => 'SYSTEM EVENT: This chat was created automatically by the AI for a new appointment.']);
        $note->forceFill(['created_at' => now()->addMinute()])->save();
    }

    public function test_the_last_message_shown_is_one_a_person_wrote(): void
    {
        $threads = $this->viewed($this->actingAs($this->contractor)->get('/portal/contractor/messages')->assertOk(), 'threads');

        $this->assertSame('Can you come Friday?', data_get($threads->first(), 'last_message.content'));
    }

    /** Homie answers in markdown, and the list showed "**$790-$1,186** labor only". */
    public function test_the_preview_is_plain_text(): void
    {
        ChatMessage::create(['thread_id' => $this->thread->id, 'role' => 'assistant', 'content' => '**$790-$1,186** labor only, materials not included.'])
            ->forceFill(['created_at' => now()->addMinutes(2)])->save();

        $threads = $this->viewed($this->actingAs($this->contractor)->get('/portal/contractor/messages')->assertOk(), 'threads');

        $this->assertSame('$790-$1,186 labor only, materials not included.', data_get($threads->first(), 'last_message.content'));
    }

    public function test_a_conversation_holds_no_system_notes(): void
    {
        $response = $this->actingAs($this->contractor)->getJson("/portal/contractor/messages/{$this->thread->id}/get")->assertOk();

        $this->assertSame(['Can you come Friday?'], array_column($this->arr($response->json('messages')), 'content'));
        $this->assertArrayNotHasKey('thread', $this->arr($response->json()));
    }

    /** The inbox named whoever else was in the thread, which can be an admin, and titled every job "Conversation". */
    public function test_a_job_conversation_names_the_customer_who_booked_and_the_job(): void
    {
        $company = Company::where('owner_id', $this->contractor->id)->sole();
        $customer = User::where('email', 'maria@example.test')->sole();
        $appointment = Appointment::create([
            'company_id' => $company->id, 'user_id' => $customer->id, 'status' => 'scheduled',
            'scheduled_at' => now()->addDay(), 'service_title' => 'Gate repair',
        ]);
        $admin = User::create([
            'first_name' => 'Sam', 'last_name' => 'Owner', 'email' => 'sam.owner@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true,
        ]);
        $thread = ChatThread::create(['is_ai_chat' => false, 'appointment_id' => $appointment->id]);
        foreach ([$admin, $this->contractor, $customer] as $person) {
            ChatParticipant::create(['thread_id' => $thread->id, 'user_id' => $person->id]);
        }

        $row = $this->viewed($this->actingAs($this->contractor)->get('/portal/contractor/messages')->assertOk(), 'threads')
            ->firstWhere('id', $thread->id);

        $this->assertSame('Maria', data_get($row, 'client.first_name'));
        $this->assertSame('Gate repair', data_get($row, 'appointment.title'));
    }

    /** It sent each message with its author's whole account record. */
    public function test_a_message_carries_only_what_the_page_shows(): void
    {
        $response = $this->actingAs($this->contractor)->getJson("/portal/contractor/messages/{$this->thread->id}/get")->assertOk();
        $this->assertSame(['id', 'content', 'user_id', 'side', 'author', 'keyword', 'created_at'], array_keys($this->arr($response->json('messages.0'))));

        $sent = $this->actingAs($this->contractor)->postJson("/portal/contractor/messages/{$this->thread->id}/send", ['message' => 'Friday works.'])->assertOk();
        $this->assertSame(['id', 'content', 'user_id', 'side', 'author', 'keyword', 'created_at'], array_keys($this->arr($sent->json('message'))));
    }

    public function test_a_link_to_a_conversation_opens_the_messages_page_on_it(): void
    {
        $this->actingAs($this->contractor)
            ->get("/portal/contractor/messages/{$this->thread->id}")
            ->assertRedirect("/portal/contractor/messages?thread={$this->thread->id}");
    }

    public function test_a_conversation_the_contractor_is_not_in_is_not_found(): void
    {
        $other = ChatThread::create(['is_ai_chat' => false]);

        $this->actingAs($this->contractor)->get("/portal/contractor/messages/{$other->id}")->assertNotFound();
    }
}
