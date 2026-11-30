<?php

declare(strict_types=1);

namespace App\Contracts\Messaging;

/** Homie's answer to a message in a conversation, queued for the assistant to write. */
interface AiReplyQueueContract
{
    /** @param array<string, mixed> $message the message being answered */
    public function queue(int $threadId, array $message, string $language): void;
}
