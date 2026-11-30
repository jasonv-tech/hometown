<?php

declare(strict_types=1);

namespace App\Actions\Platform;

use App\Models\Platform\ApiTenant;
use App\Models\Platform\ApiTenantEvent;
use Illuminate\Support\Facades\DB;

/** Erases every customer and record of a tenant, both environments, at once: the right of erasure of its end customers. */
final class DeleteTenantRecordsAction
{
    /** @return array{customers: int, records: int} */
    public function __invoke(ApiTenant $tenant, ?int $actorId = null, ?string $ip = null): array
    {
        return DB::transaction(static function () use ($tenant, $actorId, $ip): array {
            $deleted = $tenant->eraseRecords();
            ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => 'records_deleted', 'actor_user_id' => $actorId, 'ip' => $ip, 'details' => $deleted]);

            return $deleted;
        });
    }
}
