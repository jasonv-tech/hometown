<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Listing;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A row about one listing, by its listing_id. */
trait BelongsToListing
{
    /** @return BelongsTo<Listing, $this> */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }
}
