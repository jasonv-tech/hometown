<?php

declare(strict_types=1);

namespace App\Enums;

enum TaskChannelHint: string
{
    case None = 'none';
    case Call = 'call';
    case Sms = 'sms';
    case Email = 'email';
    case Visit = 'visit';
}
