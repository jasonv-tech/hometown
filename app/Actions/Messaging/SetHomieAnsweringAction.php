<?php

declare(strict_types=1);

namespace App\Actions\Messaging;

use App\Contracts\Messaging\AiReplyQueueContract;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\User;
use App\Support\ClosingWords;

/** The pro takes a text conversation over, which the auto-resume leaves alone, or hands it back to Homie, */
final readonly class SetHomieAnsweringAction
{
    public function __construct(
        private AiReplyQueueContract $aiReplies, ) {}

    /**
     * The pro takes a text conversation over, which the auto-resume leaves alone, or hands it back to Homie,
     * which answers a text from the last day still waiting so the customer does not write again.
     */
    public function execute(ChatThread $thread, bool $on): void
    {
        $thread->forceFill(['is_ai_active' => $on])->save();
        $thread->deleteMeta('ai_handoff');
        if (! $on) {
            $thread->setMeta('ai_manual_off', '1');

            return;
        }

        $thread->deleteMeta('ai_manual_off');
        $waiting = ChatMessage::query()->where('thread_id', $thread->id)->where('role', '!=', 'system')->where('is_internal', false)->latest('id')->first();
        $owner = User::query()->find($thread->metaId('sms_contractor_user_id'));
        if ($waiting === null || ! $this->stillWaiting($waiting) || ! ($owner?->may('sms.compose') ?? true) || $thread->textsOptedOut()) {
            return;
        }

        $language = $thread->metaText('sms_language');
        $this->aiReplies->queue($thread->id, $waiting->toArray(), $language !== '' ? $language : 'en');
    }

    /** A text from the customer in the last day that nobody answered and that is not a keyword or a closing "Ok". */
    private function stillWaiting(ChatMessage $last): bool
    {
        $metadata = is_array($last->metadata) ? $last->metadata : [];

        return $last->role === 'user' && $last->user_id === null && ($metadata['keyword'] ?? null) === null
            && ! ClosingWords::only($last->content)
            && $last->created_at !== null && $last->created_at->greaterThan(now()->subDay());
    }
}
