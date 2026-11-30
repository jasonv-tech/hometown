<?php

declare(strict_types=1);

namespace App\Enums;

enum CampaignStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Sending = 'sending';
    case Sent = 'sent';
    case Cancelled = 'cancelled';

    public function canTransitionTo(self $target): bool
    {
        return match ($this) {
            self::Draft => in_array($target, [self::Scheduled, self::Sending, self::Cancelled], true),
            self::Scheduled => in_array($target, [self::Sending, self::Cancelled], true),
            self::Sending => $target === self::Sent,
            self::Sent, self::Cancelled => false,
        };
    }
}
