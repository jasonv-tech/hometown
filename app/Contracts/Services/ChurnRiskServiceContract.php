<?php

declare(strict_types=1);

namespace App\Contracts\Services;

use App\Models\Customer;

/** @api how likely a customer is to stop booking; the open edition implements it too (intelligence-stub) */
interface ChurnRiskServiceContract
{
    public function compute(Customer $customer): float;

    /** @param  list<int>  $customerIds */
    public function refreshBatch(array $customerIds): void;
}
