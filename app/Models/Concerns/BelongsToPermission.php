<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Permission;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The permission relation, written once for the models that share it. */
trait BelongsToPermission
{
    /** @return BelongsTo<Permission, $this> */
    public function permission(): BelongsTo
    {
        return $this->belongsTo(Permission::class);
    }
}
