<?php

declare(strict_types=1);

namespace App\Contracts\Moderation;

use App\Models\Moderation\ModerationEvent;

/**
 * Something people post that the moderation judge reads and marks: a post, a comment, a forum topic or reply.
 *
 * @api every moderated model implements it; the moderation service calls it through the model
 */
interface Moderated
{
    public function markApproved(?string $reason = null, ?ModerationEvent $event = null): void;

    public function markRejected(string $reason, ?ModerationEvent $event = null): void;

    public function markFlagged(string $reason, ?ModerationEvent $event = null): void;

    public function authorId(): ?int;

    /** @return list<array{path: string, disk: string}> */
    public function mediaForModeration(): array;
}
