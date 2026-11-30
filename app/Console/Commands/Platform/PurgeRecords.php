<?php

declare(strict_types=1);

namespace App\Console\Commands\Platform;

use App\Actions\Platform\DeleteTenantRecordsAction;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\ApiTenantCustomer;
use App\Models\Platform\ApiTenantEvent;
use App\Models\Platform\ApiTenantRecord;
use Illuminate\Console\Command;

/** Customers and records of a tenant whose Records add-on has been off longer than the grace period are erased. */
final class PurgeRecords extends Command
{
    protected $signature = 'platform:purge-records';

    protected $description = 'Erase the Records data of tenants whose add-on has been off past the grace period';

    public function handle(DeleteTenantRecordsAction $delete): int
    {
        $holders = ApiTenantCustomer::query()->withoutGlobalScopes()->distinct()->pluck('api_tenant_id')
            ->merge(ApiTenantRecord::query()->withoutGlobalScopes()->distinct()->pluck('api_tenant_id'))->unique();
        $since = now()->subDays((int) config('platform.limits.records_grace_days'));
        $erased = 0;
        ApiTenant::query()->whereKey($holders->all())->where('records_addon', false)->each(function (ApiTenant $tenant) use ($delete, $since, &$erased): void {
            $off = ApiTenantEvent::query()->where('api_tenant_id', $tenant->id)->whereIn('event', ['records_addon_on', 'records_addon_off'])->latest('id')->first();
            if ($off === null || ($off->event === 'records_addon_off' && $off->created_at !== null && $off->created_at->lt($since))) {
                $delete($tenant);
                $erased++;
            }
        });
        $this->info("Erased the Records data of {$erased} tenants.");

        return self::SUCCESS;
    }
}
