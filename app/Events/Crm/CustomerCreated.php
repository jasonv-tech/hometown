<?php

declare(strict_types=1);

namespace App\Events\Crm;

use App\Models\Customer;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final readonly class CustomerCreated
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public Customer $customer,
    ) {}
}
