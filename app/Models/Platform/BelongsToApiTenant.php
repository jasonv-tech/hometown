<?php

declare(strict_types=1);

namespace App\Models\Platform;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rows of one API tenant. Inside an API request every query is limited to the
 * tenant the key belongs to, so another tenant's id reads as not found.
 */
trait BelongsToApiTenant
{
    public static function bootBelongsToApiTenant(): void
    {
        static::addGlobalScope('api_tenant', function (Builder $query): void {
            $tenant = ApiCaller::tenantOrNull();
            if ($tenant instanceof ApiTenant) {
                $query->whereBelongsTo($tenant, 'tenant');
            }
        });
    }

    /** @return BelongsTo<ApiTenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(ApiTenant::class, 'api_tenant_id');
    }
}
