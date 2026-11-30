<?php

declare(strict_types=1);

namespace App\Services\Moderation;

use App\Models\Moderation\ModerationEvent;

final readonly class ModerationResult
{
    /**
     * @param  array<array-key, mixed>  $classifications  score by category
     * @param  array<array-key, mixed>  $flags
     */
    public function __construct(
        public string $action,
        public string $severity,
        public array $classifications,
        public array $flags,
        public ?int $eventId,
        public ?string $reason = null,
    ) {}

    public function isApproved(): bool
    {
        return in_array($this->action, [
            ModerationEvent::ACTION_APPROVED,
            ModerationEvent::ACTION_OVERRIDE_APPROVE,
        ], true);
    }

    public function isRejected(): bool
    {
        return in_array($this->action, [
            ModerationEvent::ACTION_REJECTED,
            ModerationEvent::ACTION_OVERRIDE_REJECT,
        ], true);
    }

    public static function approved(?int $eventId = null): self
    {
        return new self(
            action: ModerationEvent::ACTION_APPROVED,
            severity: ModerationEvent::SEVERITY_LOW,
            classifications: [],
            flags: [],
            eventId: $eventId,
        );
    }

    /**
     * @param  array<array-key, mixed>  $flags
     * @param  array<array-key, mixed>  $classifications
     */
    public static function flagged(string $reason, array $flags = [], array $classifications = [], ?int $eventId = null): self
    {
        return new self(
            action: ModerationEvent::ACTION_FLAGGED,
            severity: ModerationEvent::SEVERITY_MEDIUM,
            classifications: $classifications,
            flags: $flags,
            eventId: $eventId,
            reason: $reason,
        );
    }
}
