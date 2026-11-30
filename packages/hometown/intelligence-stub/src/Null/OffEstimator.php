<?php

declare(strict_types=1);

namespace Hometown\IntelligenceStub\Null;

use App\Contracts\Pricing\EstimatorContract;
use App\Domain\Pricing\EstimateRequest;
use App\Domain\Pricing\EstimateResult;
use App\Domain\Pricing\PricingProfile;
use Override;

/** The estimator with HOMETOWN_ESTIMATOR=off: every job is declined, saying no engine is set up. */
final class OffEstimator implements EstimatorContract
{
    #[Override]
    public function estimate(EstimateRequest $request, PricingProfile $profile): EstimateResult
    {
        return new EstimateResult(EstimateResult::UNSUPPORTED, declineReason: 'engine_not_configured');
    }
}
