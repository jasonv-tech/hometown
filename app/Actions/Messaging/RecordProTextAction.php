<?php

declare(strict_types=1);

namespace App\Actions\Messaging;

use App\Models\ChatMessage;
use App\Models\ChatThread;

/** The pro texted the customer by hand while Homie was answering. Before the customer wrote it is an */
final readonly class RecordProTextAction
{
    /**
     * The pro texted the customer by hand while Homie was answering. Before the customer wrote it is an
     * introduction and Homie stays on; after, the conversation is the pro's until they switch Homie back on
     * (setHomieAnswering).
     */
    public function execute(ChatThread $thread, ChatMessage $sent): void
    {
        if (! (bool) $thread->is_ai_active) {
            return;
        }

        $customerHasWritten = ChatMessage::query()->where('thread_id', $thread->id)->where('id', '<', $sent->id)
            ->where('role', 'user')->where('is_internal', false)->exists();
        if ($customerHasWritten) {
            $thread->forceFill(['is_ai_active' => false])->save();
            $thread->setMeta('ai_handoff', '1');
        }
    }
}
