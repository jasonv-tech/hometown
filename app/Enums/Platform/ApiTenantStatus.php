<?php

declare(strict_types=1);

namespace App\Enums\Platform;

/** A tenant is pending until the team activates it; a suspended one answers 403 tenant_suspended. */
enum ApiTenantStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Suspended = 'suspended';
    // A payment failed: it keeps working until the third failure in 14 days suspends it (E3 B3).
    case PastDue = 'past_due';
}
