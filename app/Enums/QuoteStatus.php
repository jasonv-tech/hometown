<?php

declare(strict_types=1);

namespace App\Enums;

enum QuoteStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case Viewed = 'viewed';
    case Approved = 'approved';
    case Declined = 'declined';
    case Expired = 'expired';
    case Converted = 'converted';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Sent => 'Sent',
            self::Viewed => 'Viewed',
            self::Approved => 'Approved',
            self::Declined => 'Declined',
            self::Expired => 'Expired',
            self::Converted => 'Converted',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Approved, self::Declined, self::Expired, self::Converted], strict: true);
    }

    public function canTransitionTo(self $next): bool
    {
        if ($this->isTerminal()) {
            return $this === self::Approved && $next === self::Converted;
        }

        return match ($this) {
            self::Draft => $next === self::Sent,
            self::Sent => in_array($next, [self::Viewed, self::Approved, self::Declined, self::Expired], strict: true),
            self::Viewed => in_array($next, [self::Approved, self::Declined, self::Expired], strict: true),
            default => false,
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'slate',
            self::Sent => 'blue',
            self::Viewed => 'amber',
            self::Approved => 'emerald',
            self::Declined => 'red',
            self::Expired => 'zinc',
            self::Converted => 'violet',
        };
    }
}
