<?php

declare(strict_types=1);

namespace App\Enums;

enum PhotoKind: string
{
    case Before = 'before';
    case During = 'during';
    case After = 'after';
    case Issue = 'issue';
    case Reference = 'reference';
}
