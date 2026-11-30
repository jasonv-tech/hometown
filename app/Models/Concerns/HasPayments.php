<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Payment;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** The payments relation, written once for the models that share it. */
trait HasPayments
{
    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
