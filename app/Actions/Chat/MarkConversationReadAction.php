<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Models\ChatRead;
use App\Models\ChatThread;
use App\Models\Notification;
use App\Models\User;

/**
 * Someone read a conversation: their read marker moves to now, and the bell
 * rows for its messages are read, so the email two hours later has nothing to
 * remind them of. Returns how many bell rows it cleared.
 */
final class MarkConversationReadAction
{
    public function execute(ChatThread $thread, User $reader): int
    {

        ChatRead::updateOrCreate(
            ['thread_id' => $thread->id, 'user_id' => $reader->id],
            ['read_at' => now()],
        );

        return Notification::where('receiver_id', $reader->id)
            ->where('type', 'chat_message_received')
            ->where('notifiable_type', 'chat_message')
            ->whereIn('notifiable_id', $thread->messages()->select('id'))
            ->where('is_read', false)
            ->update(['is_read' => true]);
    }
}
