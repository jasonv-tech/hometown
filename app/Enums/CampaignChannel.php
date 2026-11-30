<?php

declare(strict_types=1);

namespace App\Enums;

enum CampaignChannel: string
{
    case Email = 'email';
    case Sms = 'sms';
    case Both = 'both';

    public function requiresEmail(): bool
    {
        return $this === self::Email || $this === self::Both;
    }

    public function requiresSms(): bool
    {
        return $this === self::Sms || $this === self::Both;
    }
}
