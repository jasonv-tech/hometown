<?php

declare(strict_types=1);

namespace App\Actions\Platform;

use App\Enums\Platform\ApiKeyScope;
use App\Models\Platform\ApiKey;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\ApiTenantEvent;
use Illuminate\Support\Facades\DB;

/**
 * Turns the Records add-on on or off. On, the tenant's keys that carry every other scope gain the three
 * Records scopes, as a key made then would; off, the routes refuse at once and the data stays.
 */
final class ActivateRecordsAddonAction
{
    private const array RECORDS = [ApiKeyScope::RecordsRead, ApiKeyScope::RecordsWrite, ApiKeyScope::CustomersWrite];

    public function __invoke(ApiTenant $tenant, bool $on, ?int $actorId = null): void
    {
        DB::transaction(function () use ($tenant, $on, $actorId): void {
            $tenant->forceFill(['records_addon' => $on])->save();
            if ($on) {
                $this->grantScopes($tenant);
            }

            ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => $on ? 'records_addon_on' : 'records_addon_off', 'actor_user_id' => $actorId]);
        });
    }

    private function grantScopes(ApiTenant $tenant): void
    {
        $records = array_map(static fn (ApiKeyScope $scope): string => $scope->value, self::RECORDS);
        ApiKey::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->whereNull('revoked_at')->get()->each(static function (ApiKey $key) use ($records): void {
            $scopes = array_values(array_filter((array) $key->scopes, is_string(...)));
            // A key issued before billing:manage existed carries every other scope and still counts as full.
            if (array_diff(ApiKeyScope::withoutRecords(), [ApiKeyScope::BillingManage->value], $scopes) === []) {
                $key->forceFill(['scopes' => array_values(array_unique([...$scopes, ...$records]))])->save();
            }
        });
    }
}
