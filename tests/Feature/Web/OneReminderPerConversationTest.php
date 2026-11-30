<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Jobs\ChatMessageUnreadReminderJob;
use App\Mail\ChatMessageUnreadMail;
use App\Models\ChatMessage;
use App\Models\ChatParticipant;
use App\Models\ChatThread;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Every message scheduled its own "you haven't read it" email: four short
 * messages were four emails two hours later, each promising "this reminder
 * won't repeat".
 */
final class OneReminderPerConversationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_run_of_unread_messages_is_one_email_that_counts_them(): void
    {
        Mail::fake();
        Bus::fake([ChatMessageUnreadReminderJob::class]);
        $pro = User::factory()->create(['first_name' => 'Dana', 'email_notifications' => true]);
        $customer = User::factory()->create(['first_name' => 'Jane', 'last_name' => 'Porter']);
        $thread = ChatThread::create(['is_ai_chat' => false]);
        ChatParticipant::insert([
            ['thread_id' => $thread->id, 'user_id' => $pro->id, 'joined_at' => now()],
            ['thread_id' => $thread->id, 'user_id' => $customer->id, 'joined_at' => now()],
        ]);

        foreach (['Is Tuesday all right?', 'Or Wednesday.', 'Either works.'] as $text) {
            ChatMessage::create(['thread_id' => $thread->id, 'user_id' => $customer->id, 'role' => 'user', 'content' => $text]);
        }

        $jobs = Bus::dispatched(ChatMessageUnreadReminderJob::class);
        $this->assertCount(3, $jobs);
        $jobs->each(function (mixed $job): void {
            $this->assertInstanceOf(ChatMessageUnreadReminderJob::class, $job);
            $job->handle();
        });

        Mail::assertQueuedCount(1);
        Mail::assertQueued(ChatMessageUnreadMail::class, fn (ChatMessageUnreadMail $mail): bool => $mail->hasTo($pro->email)
            && $mail->envelope()->subject === 'Jane Porter sent you 3 messages'
            && str_contains($mail->render(), 'Either works.'));
    }
}
