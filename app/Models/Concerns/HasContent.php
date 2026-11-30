<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** The content relation, written once for the models that share it. */
trait HasContent
{
    /** @return MorphTo<Model, $this> */
    public function content(): MorphTo
    {
        return $this->morphTo();
    }
}
