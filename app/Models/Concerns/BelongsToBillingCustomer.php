<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Platform\BillingCustomer;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The billingCustomer relation, written once for the models that share it. */
trait BelongsToBillingCustomer
{
    /** @return BelongsTo<BillingCustomer, $this> */
    public function billingCustomer(): BelongsTo
    {
        return $this->belongsTo(BillingCustomer::class);
    }
}
