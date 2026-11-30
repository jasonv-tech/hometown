<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\CrmNote;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** The notes relation, written once for the models that share it. */
trait HasNotes
{
    /** @return MorphMany<CrmNote, $this> */
    public function notes(): MorphMany
    {
        return $this->morphMany(CrmNote::class, 'subject');
    }
}
