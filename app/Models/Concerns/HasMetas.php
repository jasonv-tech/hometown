<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Meta;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** The metas relation, written once for the models that share it. */
trait HasMetas
{
    /** @return MorphMany<Meta, $this> */
    public function metas(): MorphMany
    {
        return $this->morphMany(Meta::class, 'metable');
    }
}
