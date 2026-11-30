<?php

declare(strict_types=1);

namespace Hometown\IntelligenceStub\Null;

use App\Contracts\Services\ChurnRiskServiceContract;
use App\Models\Customer;
use Override;

/** The open edition's ChurnRiskServiceContract: answers as if no assistant were configured. */
final class NullChurnRisk implements ChurnRiskServiceContract
{
    #[Override]
    public function compute(Customer $customer): float
    {
        return 0.0;
    }

    /** @param list<int> $customerIds */
    #[Override]
    public function refreshBatch(array $customerIds): void {}
}
