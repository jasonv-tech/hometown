<?php

declare(strict_types=1);

namespace App\Enums\Platform;

/** A developer's account on the Estimate API, or a pro's own business reached through the Business API. */
enum ApiTenantKind: string
{
    case Tenant = 'tenant';
    case Business = 'business';
}
