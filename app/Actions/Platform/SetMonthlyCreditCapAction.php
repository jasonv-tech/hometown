<?php

declare(strict_types=1);

namespace App\Actions\Platform;

use App\Models\Platform\ApiTenant;
use App\Models\Platform\ApiTenantEvent;

/** The most live credits a tenant may spend in a calendar month of its time zone; null lifts the cap. */
final readonly class SetMonthlyCreditCapAction
{
    public function execute(ApiTenant $tenant, ?int $cap, ?int $actorId, string $via): void
    {
        $tenant->forceFill(['monthly_credit_cap' => $cap])->save();
        ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => 'monthly_cap_changed', 'actor_user_id' => $actorId, 'details' => ['cap' => $cap, 'via' => $via]]);
    }
}
