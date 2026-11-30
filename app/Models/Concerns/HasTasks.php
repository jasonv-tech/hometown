<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\CrmTask;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** The tasks relation, written once for the models that share it. */
trait HasTasks
{
    /** @return MorphMany<CrmTask, $this> */
    public function tasks(): MorphMany
    {
        return $this->morphMany(CrmTask::class, 'subject');
    }
}
