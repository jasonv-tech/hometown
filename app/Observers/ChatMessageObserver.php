<?php

declare(strict_types=1);

namespace App\Observers;

use App\Jobs\ChatMessageUnreadReminderJob;
use App\Models\ChatMessage;
use App\Models\Notification;
use App\Support\ChatText;
use App\Support\Typed;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Fans out a "chat_message_received" notification to every participant of the thread except the message's own author.
 * The notification row uses the existing polymorphic `notifications` table (sender_id, receiver_id, notifiable_type/id,
 * type, is_read). More in docs/internal/audit/ChatMessageObserver.md.
 */
final class ChatMessageObserver
{
    public function created(ChatMessage $message): void
    {
        // System pipeline events (Context sync, Appointment scheduled, etc.) never produce notifications, they're
        // internal AI plumbing.
        if ($message->role === 'system') {
            return;
        }

        $thread = $message->thread()->with('participants:id,thread_id,user_id')->first();
        if (($thread === null)) {
            return;
        }

        // Homie answering in a customer's own chat: they are reading it as it arrives.
        if ($thread->is_ai_chat && $message->user_id === null) {
            return;
        }

        // Recipients: every distinct human participant who isn't the message author, deduplicated in case the same
        // user is attached twice.
        $authorId = $message->user_id;
        $receivers = $thread->participants
            ->pluck('user_id')
            ->filter()
            ->unique()
            ->reject(fn (mixed $uid): bool => Typed::int($uid) === $authorId)
            ->values();

        if ($receivers->isEmpty()) {
            return;
        }

        $this->notifyEach($receivers, $authorId, $message);
    }

    /**
     * Each receiver gets the in-app notice and a push, one failure not stopping the others.
     *
     * @param  Collection<int, mixed>  $receivers
     * @param  int<0, max>|null  $authorId
     */
    private function notifyEach(Collection $receivers, ?int $authorId, ChatMessage $message): void
    {
        foreach ($receivers as $receiverId) {
            try {
                $note = Notification::create([
                    'sender_id' => $authorId,
                    'receiver_id' => $receiverId,
                    'notifiable_type' => 'chat_message',
                    'notifiable_id' => $message->id,
                    'type' => 'chat_message_received',
                    'message' => ChatText::preview($message->content, 240),
                    'is_read' => false,
                    'sent_at' => now(),
                ]);

                // Schedule the reminder for 2h from now. If the receiver opens
                // the thread before then, the read marker flips is_read=true
                // and the job becomes a no-op.
                dispatch(new ChatMessageUnreadReminderJob($note->id))->delay(now()->addHours(2));
            } catch (Throwable $e) {
                Log::warning('[ChatMessageObserver] notify failed', [
                    'message_id' => $message->id,
                    'receiver_id' => $receiverId,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
