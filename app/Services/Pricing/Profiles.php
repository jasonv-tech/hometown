<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Domain\Pricing\PricingProfile;
use App\Models\Platform\ApiTenantTaskRate;

/** The profiles quotes are priced for: a business on the site, Hometown's going rate, or an API tenant. */
final class Profiles
{
    /** @param list<ApiTenantTaskRate> $taskRows the tenant's own numbers for some tasks, in the environment priced */
    public static function forTenant(string $regionCode, string $locale, ?float $tenantRate, ?float $override = null, array $taskRows = []): PricingProfile
    {
        return new PricingProfile(new TenantRateResolver($override, $tenantRate, $taskRows), $regionCode, $locale);
    }
}
