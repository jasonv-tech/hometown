<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Store\Plugin;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The plugin relation, written once for the models that share it. */
trait BelongsToPlugin
{
    /** @return BelongsTo<Plugin, $this> */
    public function plugin(): BelongsTo
    {
        return $this->belongsTo(Plugin::class);
    }
}
