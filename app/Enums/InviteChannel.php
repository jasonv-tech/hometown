<?php

declare(strict_types=1);

namespace App\Enums;

enum InviteChannel: string
{
    case Email = 'email';
    case Sms = 'sms';
    case Link = 'link';
    case Social = 'social';
}
