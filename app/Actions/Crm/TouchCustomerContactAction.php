<?php

declare(strict_types=1);

namespace App\Actions\Crm;

use App\Models\Customer;

final readonly class TouchCustomerContactAction
{
    public function execute(Customer $customer): void
    {
        $customer->update(['last_contact_at' => now()]);
    }
}
