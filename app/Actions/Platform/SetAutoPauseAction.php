<?php

declare(strict_types=1);

namespace App\Actions\Platform;

use App\Enums\Platform\ApiKeyEnvironment;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\ApiTenantEvent;
use Illuminate\Support\Facades\DB;

/** Whether the keys of one environment pause on their own when their traffic looks unusual; each change is on the account's activity. */
final class SetAutoPauseAction
{
    public function execute(ApiTenant $tenant, ApiKeyEnvironment $environment, bool $on, int $actorId): void
    {
        $column = 'auto_pause_on_anomaly_'.$environment->value;
        if ($tenant->getAttribute($column) === $on) {
            return;
        }

        DB::transaction(static function () use ($tenant, $environment, $on, $actorId, $column): void {
            $tenant->forceFill([$column => $on])->save();
            ApiTenantEvent::query()->create([
                'api_tenant_id' => $tenant->id,
                'event' => $on ? 'auto_pause_on' : 'auto_pause_off',
                'actor_user_id' => $actorId,
                'details' => ['environment' => $environment->value],
            ]);
        });
    }
}
