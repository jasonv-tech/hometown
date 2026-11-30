<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\SpecialtySubtype;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The specialtySubtype relation, written once for the models that share it. */
trait BelongsToSpecialtySubtype
{
    /** @return BelongsTo<SpecialtySubtype, $this> */
    public function specialtySubtype(): BelongsTo
    {
        return $this->belongsTo(SpecialtySubtype::class);
    }
}
