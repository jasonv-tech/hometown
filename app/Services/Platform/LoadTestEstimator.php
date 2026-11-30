<?php

declare(strict_types=1);

namespace App\Services\Platform;

use App\Contracts\Pricing\EstimatorContract;
use App\Domain\Pricing\EstimateRequest;
use App\Domain\Pricing\EstimateResult;
use App\Domain\Pricing\PricingProfile;
use App\Domain\Pricing\Quote;
use Override;

/** PLATFORM_STUB_MODEL outside production: every estimate prices the sandbox fence with no model call, so a
 * load test measures the API, the locks and the ledger at no AI cost. Same numbers as the priced fixture. */
final class LoadTestEstimator implements EstimatorContract
{
    #[Override]
    public function estimate(EstimateRequest $request, PricingProfile $profile): EstimateResult
    {
        return new EstimateResult(
            EstimateResult::PRICED,
            new Quote('home-improvement.fence.install', 'linear_foot', 100, 18, 9.45, 2, 72, 'typical', 1036.8, 1555.2, true, steps: [
                'Scope: 100 linear feet of fence (install)',
                'Hours: 4.00 setup + (100 x 0.1400 per linear foot) = 18.00 labor hours',
                'Rate: $72.00/hr, going rate for fence work, no rate on file',
                'Labor: 18.00 h x $72.00 = $1,296.00',
                'Crew of 2: same 18.0 labor hours and the same cost, finished in about 9.4 hours on site',
            ]),
            scope: ['task' => 'home-improvement.fence.install', 'trade' => 'fence', 'action' => 'install', 'unit' => 'linear_foot', 'confidence' => 'high'],
        );
    }
}
