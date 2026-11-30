<?php

declare(strict_types=1);

namespace App\Actions\Crm;

use App\Models\Customer;

final readonly class UpdateCustomerAction
{
    /** @param  array<string, mixed>  $data */
    public function execute(Customer $customer, array $data): Customer
    {
        $customer->fill($data)->save();
        $customer->refresh();

        return $customer;
    }
}
