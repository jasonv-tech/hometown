<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Contracts\Pricing\EstimatorContract;
use App\Domain\Pricing\EstimateRequest;
use App\Domain\Pricing\EstimateResult;
use App\Domain\Pricing\PricingProfile;
use App\Domain\Pricing\Quote;
use Override;
use RuntimeException;

/** An estimator that answers what the test says and keeps what it was asked, so async tests run alike with or without the engine. */
final class FakeEstimator implements EstimatorContract
{
    /** @var list<array{request: EstimateRequest, profile: PricingProfile}> */
    public array $asked = [];

    public function __construct(private readonly string $answer = 'priced') {}

    #[Override]
    public function estimate(EstimateRequest $request, PricingProfile $profile): EstimateResult
    {
        $this->asked[] = ['request' => $request, 'profile' => $profile];

        return match ($this->answer) {
            'throws' => throw new RuntimeException('the estimator broke'),
            'failed' => new EstimateResult(EstimateResult::FAILED),
            'region' => new EstimateResult(EstimateResult::UNSUPPORTED, declineReason: 'unsupported_in_region'),
            default => new EstimateResult(
                EstimateResult::PRICED,
                new Quote('home-improvement.fence.install', 'linear_foot', 100, 18, 9.45, 2, 72, 'typical', 1036.8, 1555.2, true, steps: ['Scope: 100 linear feet of fence (install)']),
                scope: ['task' => 'home-improvement.fence.install', 'trade' => 'fence', 'action' => 'install', 'unit' => 'linear_foot', 'quantity' => 100, 'confidence' => 'high'],
                modelCalls: 1,
            ),
        };
    }

    public function lastRequest(): EstimateRequest
    {
        $last = end($this->asked);
        if ($last === false) {
            throw new RuntimeException('the estimator was never asked');
        }

        return $last['request'];
    }

    public function lastProfile(): PricingProfile
    {
        $last = end($this->asked);
        if ($last === false) {
            throw new RuntimeException('the estimator was never asked');
        }

        return $last['profile'];
    }
}
