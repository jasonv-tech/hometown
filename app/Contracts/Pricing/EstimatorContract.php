<?php

declare(strict_types=1);

namespace App\Contracts\Pricing;

use App\Domain\Pricing\EstimateRequest;
use App\Domain\Pricing\EstimateResult;
use App\Domain\Pricing\PricingProfile;

/** Text or photos in; hours, rate, breakdown and range out. No conversation state. */
interface EstimatorContract
{
    public function estimate(EstimateRequest $request, PricingProfile $profile): EstimateResult;
}
