<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Deal;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** The deals relation, written once for the models that share it. */
trait HasDeals
{
    /** @return HasMany<Deal, $this> */
    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class);
    }
}
