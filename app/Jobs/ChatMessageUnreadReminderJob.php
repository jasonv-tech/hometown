<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Mail\ChatMessageUnreadMail;
use App\Models\ChatMessage;
use App\Models\Notification;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Dispatched two hours after a message arrives, or at once for a STOP about a job still ahead. Still unread then, the
 * reader gets one email for the conversation: every message schedules this job, and only the latest unread one sends,
 * counting the others. A STOP is its own notice, not one of them.
 */
final class ChatMessageUnreadReminderJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $notificationId) {}

    public function handle(): void
    {
        // Not one already opened, and only a chat message's.
        $note = Notification::find($this->notificationId);
        if ($note === null || $note->is_read || $note->type !== 'chat_message_received') {
            return;
        }

        $message = ChatMessage::with('thread')->find($note->notifiable_id);
        if (($message === null) || ($message->thread === null)) {
            return;
        }

        $unread = $this->unreadRun($note, $message);
        if ($unread === null) {
            return;
        }

        $receiver = User::find($note->receiver_id);
        $sender = ($note->sender_id ?? 0) !== 0 ? User::find($note->sender_id) : null;
        // Someone who turned email off in their settings is not emailed about it.
        if (($receiver?->hearsByEmail() !== true)) {
            return;
        }

        try {
            Mail::to($receiver->email)->send(new ChatMessageUnreadMail(
                receiver: $receiver,
                sender: $sender,
                message: $message,
                unread: $unread,
            ));
            Log::info('[ChatMessageUnreadReminder] email sent', [
                'notification_id' => $note->id,
                'thread_id' => $message->thread_id,
                'receiver_id' => $receiver->id,
            ]);
        } catch (Throwable $throwable) {
            Log::error('[ChatMessageUnreadReminder] email failed', [
                'notification_id' => $note->id,
                'error' => $throwable->getMessage(),
            ]);
        }
    }

    /**
     * One reminder for a run of messages: the latest one sends it, and counts them all. Null when this one is not the
     * latest.
     */
    private function unreadRun(Notification $note, ChatMessage $message): ?int
    {
        if (($message->metadata['keyword'] ?? null) === 'opt_out') {
            return 1;
        }

        $waiting = Notification::query()
            ->where('receiver_id', $note->receiver_id)
            ->where('type', 'chat_message_received')
            ->where('notifiable_type', 'chat_message')
            ->where('is_read', false)
            ->whereIn('notifiable_id', ChatMessage::where('thread_id', $message->thread_id)->whereNull('metadata->keyword')->select('id'))
            ->pluck('id');

        return Typed::int($waiting->max()) === $note->id ? $waiting->count() : null;
    }
}
