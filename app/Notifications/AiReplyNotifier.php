<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Support\PlainText;
use App\Support\Typed;

/**
 * Pushes the assistant's latest reply to the contractor who owns the SMS line, so they can watch the AI answering
 * customers for them in real time. Skipped when the contractor is texting their own line to self-book (that would be
 * pushing them their own conversation).
 */
class AiReplyNotifier
{
    public function notify(ChatThread $thread): void
    {
        if ($thread->origin_type !== 'sms') {
            return;
        }

        $contractorId = Typed::int($thread->getMeta('sms_contractor_user_id'));
        if (Typed::filled($thread->getMeta('sms_is_self')) !== null || $contractorId === 0) {
            return;
        }

        $reply = ChatMessage::where('thread_id', $thread->id)
            ->where('role', 'assistant')
            ->latest('id')
            ->first();
        if ($reply === null) {
            return;
        }

        $preview = trim(PlainText::fromMarkdown((string) $reply->content));
        if ($preview === '') {
            return;
        }

        // Held for the pro's quiet hours like every other push: the assistant
        // answers customers at 11pm, and the pro reads about it at 8am.
        resolve(PushNotifier::class)->sendToUser(
            $contractorId,
            'Assistant replied',
            mb_substr($preview, 0, 140),
            ['type' => 'sms', 'thread_id' => (string) $thread->id],
        );
    }
}
