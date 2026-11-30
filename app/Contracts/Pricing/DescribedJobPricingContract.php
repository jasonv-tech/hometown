<?php

declare(strict_types=1);

namespace App\Contracts\Pricing;

use App\Domain\Pricing\Quote;
use App\Models\Company;

/**
 * A job described in words, priced for a company: null when it is not a job the engine prices.
 *
 * @api the open edition implements it too (intelligence-stub)
 */
interface DescribedJobPricingContract
{
    public function quote(string $described, ?Company $company): ?Quote;
}
