<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A row about one CRM customer, by its customer_id. */
trait BelongsToCustomer
{
    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
