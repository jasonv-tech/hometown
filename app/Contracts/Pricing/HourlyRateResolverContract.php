<?php

declare(strict_types=1);

namespace App\Contracts\Pricing;

use App\Models\TaskRate;

/**
 * Whose hourly rate prices a task: a business on the site (CompanyRateResolver)
 * or an API tenant (TenantRateResolver).
 */
interface HourlyRateResolverContract
{
    /** @return array{0: float, 1: string} the rate and its App\Enums\RateSource value */
    public function resolve(TaskRate $rate): array;
}
