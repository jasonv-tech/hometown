<?php

declare(strict_types=1);

namespace App\Domain\Pricing;

use App\Contracts\Pricing\HourlyRateResolverContract;

/**
 * Who a quote is for: the region whose hours and rates apply, the currency it is
 * written in, and whose hourly rate prices it. Built by App\Services\Pricing\Profiles,
 * so nothing here knows a company or a tenant.
 */
final readonly class PricingProfile
{
    public const string HOMETOWN_REGION = 'US-MS';

    /**
     * @param  bool  $generalRule  Jason's $75-$100 an hour for general work (config('pricing.engine.labor')):
     *                             Hometown's rule, in dollars, never a tenant's
     */
    public function __construct(
        public HourlyRateResolverContract $rates,
        public string $regionCode = self::HOMETOWN_REGION,
        public string $locale = 'en-US',
        public bool $generalRule = false,
    ) {}

    /** Hometown's own region, where every task is priced from the base rows. */
    public function isHometownRegion(): bool
    {
        return $this->regionCode === self::HOMETOWN_REGION;
    }
}
