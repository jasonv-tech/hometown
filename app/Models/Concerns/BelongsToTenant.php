<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Platform\ApiTenant;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The tenant relation, written once for the models that share it. */
trait BelongsToTenant
{
    /** @return BelongsTo<ApiTenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(ApiTenant::class, 'api_tenant_id');
    }
}
