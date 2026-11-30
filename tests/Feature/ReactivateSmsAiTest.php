<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\GenerateAiReply;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * Homie takes the conversations a pro only opened and never the ones the pro is having: Jason, 30-oct and 6-nov, came
 * back to Rosa's thread to find Homie offering her other times fifteen minutes after he told her he was on his way.
 * More in docs/internal/audit/ReactivateSmsAiTest.md.
 */
final class ReactivateSmsAiTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_explicit_ai_off_is_never_auto_resumed(): void
    {
        Queue::fake();
        $thread = $this->openedByThePro(quietMinutes: 120);
        $thread->setMeta('ai_manual_off', '1');

        $this->artisan('sms:reactivate-ai 5')->assertSuccessful();

        $this->assertFalse((bool) $thread->refresh()->is_ai_active);
        $this->assertSame('1', $thread->refresh()->getMeta('ai_manual_off'));
        Queue::assertNotPushed(GenerateAiReply::class);
    }

    public function test_the_answer_to_the_pros_opening_lines_goes_to_homie(): void
    {
        Queue::fake();
        $thread = $this->openedByThePro(quietMinutes: 6);

        $this->artisan('sms:reactivate-ai 5')->assertSuccessful();

        $this->assertTrue((bool) $thread->refresh()->is_ai_active);
        Queue::assertPushed(GenerateAiReply::class);
    }

    public function test_the_pro_gets_the_first_minutes(): void
    {
        Queue::fake();
        $thread = $this->openedByThePro(quietMinutes: 3);

        $this->artisan('sms:reactivate-ai 5')->assertSuccessful();

        $this->assertFalse((bool) $thread->refresh()->is_ai_active);
        Queue::assertNotPushed(GenerateAiReply::class);
    }

    public function test_nothing_resumes_when_the_contractor_spoke_last(): void
    {
        Queue::fake();
        $thread = $this->openedByThePro(quietMinutes: 120);
        $this->message($thread, 'contractor', 'How about 2pm?', 60);

        $this->artisan('sms:reactivate-ai 5')->assertSuccessful();

        $this->assertFalse((bool) $thread->refresh()->is_ai_active);
        Queue::assertNotPushed(GenerateAiReply::class);
    }

    public function test_a_conversation_the_pro_is_having_by_hand_stays_theirs(): void
    {
        Queue::fake();
        $thread = $this->thread();
        $this->message($thread, 'contractor', 'Good morning. What time is good for you to run the electrical for the 2 exterior lights?', 131);
        $this->message($thread, 'user', 'You had told me 10 this morning. Is there a better time for you?', 130);
        $this->message($thread, 'contractor', 'Okay. Its about 45 minutes so it may be closer to 11 if thats okay', 129);
        $this->message($thread, 'contractor', 'Im about 30 minutes away', 17);
        $this->message($thread, 'user', 'Ok I will be there', 15);

        $this->artisan('sms:reactivate-ai 5')->assertSuccessful();
        $this->travel(3)->hours();
        $this->artisan('sms:reactivate-ai 5')->assertSuccessful();

        $this->assertFalse((bool) $thread->refresh()->is_ai_active);
        Queue::assertNotPushed(GenerateAiReply::class);
    }

    public function test_opening_lines_on_a_new_day_still_go_to_homie(): void
    {
        Queue::fake();
        $thread = $this->thread();
        $this->message($thread, 'user', 'Is Thursday open?', 3 * 24 * 60);
        $this->message($thread, 'contractor', 'Thursday works, I will text you a time.', 3 * 24 * 60 - 2);
        $this->message($thread, 'contractor', 'Jason here again about the gutters. Please send a photo of the corner that leaks.', 30);
        $this->message($thread, 'user', 'Here it is, the one by the garage.', 20);

        $this->artisan('sms:reactivate-ai 5')->assertSuccessful();

        Queue::assertPushed(GenerateAiReply::class);
    }

    /** `created_at` is guarded, so back-date it after the insert. */
    private function message(ChatThread $thread, string $role, string $text, int $minutesAgo): ChatMessage
    {
        $message = ChatMessage::create([
            'thread_id' => $thread->id,
            'role' => $role,
            'content' => $text,
        ]);
        $message->forceFill(['created_at' => now()->subMinutes($minutesAgo)])->save();

        return $message;
    }

    private function thread(): ChatThread
    {
        return ChatThread::create([
            'origin_type' => 'sms',
            'session_id' => 'sms:+15550001111|+15550002222',
            'is_guest' => true,
            'is_ai_chat' => false,
            'is_ai_active' => false,
        ]);
    }

    private function openedByThePro(int $quietMinutes): ChatThread
    {
        $thread = $this->thread();
        $this->message($thread, 'contractor', 'Hey, this is Jason. Please reply with your name and address.', $quietMinutes + 10);
        $this->message($thread, 'contractor', 'And a photo of the spot.', $quietMinutes + 9);
        // The customer answers the opening lines and is left waiting.
        $this->message($thread, 'user', 'Thursday works, what time?', $quietMinutes);

        return $thread;
    }
}
