<?php

declare(strict_types=1);

namespace Hometown\IntelligenceStub\Null;

use App\Contracts\Services\CustomerHealthScoreServiceContract;
use App\Models\Customer;
use Override;

/** The open edition's CustomerHealthScoreServiceContract: answers as if no assistant were configured. */
final class NullHealthScore implements CustomerHealthScoreServiceContract
{
    #[Override]
    public function compute(Customer $customer): int
    {
        return 0;
    }

    /** @param list<int> $customerIds */
    #[Override]
    public function refreshBatch(array $customerIds): void {}
}
