<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Actions\Messaging\SetHomieAnsweringAction;
use App\Jobs\GenerateAiReply;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Support\ClosingWords;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Rosa, 30-oct: Jason moved her visit to 9:30 by hand, she answered "It's no problem", and Homie came back on its own
 * fifteen minutes later with other times; Jason's tap on the switch then had it answer her "Ok". On 6-nov her
 * "Ok I will be there" woke it again: a conversation the pro is having stays theirs whatever the customer says.
 */
final class HomieStaysOutOfTheProsArrangementTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_closing_word_after_the_pro_arranged_the_visit_does_not_wake_homie(): void
    {
        Queue::fake();
        $thread = $this->kaleysMorning();
        $this->message($thread, 'user', "It's no problem", 16);

        $this->artisan('sms:reactivate-ai 5')->assertSuccessful();

        $this->assertFalse((bool) $thread->refresh()->is_ai_active);
        Queue::assertNotPushed(GenerateAiReply::class);
    }

    public function test_a_question_left_unanswered_waits_for_the_pro(): void
    {
        Queue::fake();
        $thread = $this->kaleysMorning();
        $this->message($thread, 'user', 'Should I leave the gate open?', 16);

        $this->artisan('sms:reactivate-ai 5')->assertSuccessful();

        $this->assertFalse((bool) $thread->refresh()->is_ai_active);
        Queue::assertNotPushed(GenerateAiReply::class);
    }

    public function test_handing_back_does_not_answer_an_ok(): void
    {
        Queue::fake();
        $thread = $this->kaleysMorning();
        $this->message($thread, 'user', 'Ok', 0);

        resolve(SetHomieAnsweringAction::class)->execute($thread, true);

        $this->assertTrue((bool) $thread->refresh()->is_ai_active);
        Queue::assertNotPushed(GenerateAiReply::class);
    }

    public function test_handing_back_answers_a_question(): void
    {
        Queue::fake();
        $thread = $this->kaleysMorning();
        $this->message($thread, 'user', 'Can you bring the lights too?', 0);

        resolve(SetHomieAnsweringAction::class)->execute($thread, true);

        Queue::assertPushed(GenerateAiReply::class);
    }

    #[DataProvider('closings')]
    public function test_what_closes_a_turn(string $text, bool $closes): void
    {
        $this->assertSame($closes, ClosingWords::only($text));
    }

    /** @return iterable<string, array{string, bool}> */
    public static function closings(): iterable
    {
        yield 'no problem' => ["It's no problem", true];
        yield 'ok' => ['Ok', true];
        yield 'thank you' => ['Thank you', true];
        yield 'thanks a lot' => ['Thanks so much!', true];
        yield 'sounds good' => ['Sounds good 👍', true];
        yield 'thumbs up' => ['👍', true];
        yield 'spanish' => ['Ok, muchas gracias', true];
        yield 'a time agreed' => ['9:30 should be fine', false];
        yield 'a date' => ['October 30 (today)', false];
        yield 'a correction' => ['Your first text this morning said 9:30', false];
        yield 'a refusal' => ['No', false];
        yield 'a question' => ['Ok, what time?', false];
        yield 'empty' => ['', false];
    }

    private function kaleysMorning(): ChatThread
    {
        $thread = ChatThread::create(['origin_type' => 'sms', 'session_id' => 'sms:+14805550175|+16625550103', 'is_guest' => true, 'is_ai_chat' => false, 'is_ai_active' => false]);
        $thread->setMeta('ai_handoff', '1');
        $this->message($thread, 'assistant', 'Friday, October 30 at 11:30 AM is booked at 88 Magnolia Ave.', 120);
        $this->message($thread, 'contractor', 'Good morning. I just realized your in long beach, is there anyway I can come by early, say 930?', 24);
        $this->message($thread, 'user', '9:30 should be fine', 22);
        $this->message($thread, 'contractor', 'Great, thanks. I apologize for the mix up. Ill see you at 930!', 21);

        return $thread;
    }

    private function message(ChatThread $thread, string $role, string $text, int $minutesAgo): void
    {
        ChatMessage::create(['thread_id' => $thread->id, 'role' => $role, 'content' => $text])
            ->forceFill(['created_at' => now()->subMinutes($minutesAgo)])->save();
    }
}
