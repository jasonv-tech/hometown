<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Actions\Chat\OpenAppointmentThreadAction;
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
 * The client portal named every conversation "AI Assistant", previewed replies with their markdown and system notes,
 * opened a linked thread as "Loading…", offered times that had passed as blank buttons, and listed notifications with
 * no sender and no way to open them.
 */
final class TheClientsConversationsReadWellTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::create([
            'first_name' => 'Maria', 'last_name' => 'Lopez', 'email' => 'maria@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true, 'email_verified_at' => now(),
        ]);
    }

    public function test_a_conversation_with_the_assistant_is_named_by_what_was_asked(): void
    {
        $thread = $this->assistantThread();
        ChatMessage::create(['thread_id' => $thread->id, 'role' => 'system', 'content' => 'SYSTEM EVENT: Context sync']);

        $chat = collect($this->arr($this->actingAs($this->customer)->getJson('/portal/chat/list')->assertOk()->json('chats')))->firstWhere('id', $thread->id);

        $this->assertSame('Need my gutters cleaned, one story house', data_get($chat, 'chat_name'));
        $this->assertSame('Hometown Workforce can do it. Starting price: $150-$200.', data_get($chat, 'last_message'));
    }

    public function test_a_thread_opened_from_a_link_brings_its_name_and_only_times_still_ahead(): void
    {
        $thread = $this->assistantThread();
        ChatMessage::create(['thread_id' => $thread->id, 'role' => 'assistant', 'content' => 'Pick a time.', 'metadata' => ['ai_result' => ['proposed_times' => [
            ['start' => now()->subDays(9)->toIso8601String(), 'time_label' => 'Wed Sep 16, 8:00 AM'],
            ['start' => now()->addDays(5)->toIso8601String(), 'time_label' => 'Next week, 8:00 AM'],
        ]]]]);

        $response = $this->actingAs($this->customer)->getJson("/portal/chat/{$thread->id}/messages")->assertOk();

        $this->assertSame('Need my gutters cleaned, one story house', $response->json('chat.chat_name'));
        $this->assertSame(['Next week, 8:00 AM'], array_column($this->arr($response->json('proposed_times')), 'time_label'));
    }

    public function test_a_message_from_the_pro_is_a_notification_with_a_sender_and_a_link(): void
    {
        $pro = User::create([
            'first_name' => 'Dana', 'last_name' => 'Whitfield', 'email' => 'dana@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true, 'is_contractor' => true,
        ]);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $appointment = Appointment::create([
            'company_id' => $company->id, 'user_id' => $this->customer->id, 'status' => 'scheduled',
            'scheduled_at' => now()->addDays(3), 'service_title' => 'Fence repair',
        ]);
        $thread = resolve(OpenAppointmentThreadAction::class)->execute($appointment);
        ChatMessage::create(['thread_id' => $thread->id, 'user_id' => $pro->id, 'role' => 'user', 'content' => '**On my way**, see you at 9.']);

        $note = $this->viewed($this->actingAs($this->customer)->get('/portal/client/notifications')->assertOk(), 'notifications')->first();

        // Who wrote, and about which job.
        $this->assertSame('Whitfield Fence & Deck · Fence repair', data_get($note, 'title'));
        $this->assertSame('On my way, see you at 9.', data_get($note, 'message'));
        $this->assertSame("/portal/chat/{$thread->id}", data_get($note, 'link'));
    }

    private function assistantThread(): ChatThread
    {
        $thread = ChatThread::create(['is_ai_chat' => true]);
        ChatParticipant::create(['thread_id' => $thread->id, 'user_id' => $this->customer->id]);
        ChatMessage::create(['thread_id' => $thread->id, 'user_id' => $this->customer->id, 'role' => 'user', 'content' => 'Need my gutters cleaned, one story house']);
        ChatMessage::create(['thread_id' => $thread->id, 'role' => 'assistant', 'content' => '**[Hometown Workforce]** can do it. **Starting price:** $150-$200.']);

        return $thread;
    }
}
