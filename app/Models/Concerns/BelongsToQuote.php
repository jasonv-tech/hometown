<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Quote;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A row about one quote, by its quote_id. */
trait BelongsToQuote
{
    /** @return BelongsTo<Quote, $this> */
    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }
}
