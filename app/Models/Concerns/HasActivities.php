<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\ActivityEntry;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** The activities relation, written once for the models that share it. */
trait HasActivities
{
    /** @return MorphMany<ActivityEntry, $this> */
    public function activities(): MorphMany
    {
        return $this->morphMany(ActivityEntry::class, 'subject');
    }
}
