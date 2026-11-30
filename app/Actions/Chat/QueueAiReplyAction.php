<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Contracts\Messaging\AiReplyQueueContract;
use App\Jobs\GenerateAiReply;
use Override;

/** Queues Homie's answer on the ai queue. */
final readonly class QueueAiReplyAction implements AiReplyQueueContract
{
    #[Override]
    public function queue(int $threadId, array $message, string $language): void
    {
        dispatch(new GenerateAiReply($threadId, $message, $language))->onQueue('ai');
    }
}
