<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Deal;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The deal relation, written once for the models that share it. */
trait BelongsToDeal
{
    /** @return BelongsTo<Deal, $this> */
    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }
}
