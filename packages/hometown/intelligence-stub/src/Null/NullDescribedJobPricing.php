<?php

declare(strict_types=1);

namespace Hometown\IntelligenceStub\Null;

use App\Contracts\Pricing\DescribedJobPricingContract;
use App\Domain\Pricing\Quote;
use App\Models\Company;
use Override;

/** The open edition's DescribedJobPricingContract: answers as if no assistant were configured. */
final class NullDescribedJobPricing implements DescribedJobPricingContract
{
    #[Override]
    public function quote(string $described, ?Company $company): ?Quote
    {
        return null;
    }
}
