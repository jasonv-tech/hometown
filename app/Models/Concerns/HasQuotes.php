<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Quote;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** The quotes relation, written once for the models that share it. */
trait HasQuotes
{
    /** @return HasMany<Quote, $this> */
    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class);
    }
}
