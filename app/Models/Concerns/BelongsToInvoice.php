<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Invoice;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The invoice relation, written once for the models that share it. */
trait BelongsToInvoice
{
    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
