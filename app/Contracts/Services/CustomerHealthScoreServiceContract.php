<?php

declare(strict_types=1);

namespace App\Contracts\Services;

use App\Models\Customer;

/** @api a customer's health score; the open edition implements it too (intelligence-stub) */
interface CustomerHealthScoreServiceContract
{
    public function compute(Customer $customer): int;

    /** @param  list<int>  $customerIds */
    public function refreshBatch(array $customerIds): void;
}
