<?php

declare(strict_types=1);

namespace App\Enums;

enum ActivityActorType: string
{
    case User = 'user';
    case System = 'system';
    case Ai = 'ai';
    case Customer = 'customer';
}
