<?php

declare(strict_types=1);

namespace App\Enums\Developers;

/** A developer account waiting for the team, working, or stopped. */
enum DeveloperStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Suspended = 'suspended';
}
