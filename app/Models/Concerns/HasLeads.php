<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Lead;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** The leads relation, written once for the models that share it. */
trait HasLeads
{
    /** @return HasMany<Lead, $this> */
    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }
}
