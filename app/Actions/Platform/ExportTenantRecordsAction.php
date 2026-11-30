<?php

declare(strict_types=1);

namespace App\Actions\Platform;

use App\Http\Resources\PublicApi\CustomerResource;
use App\Http\Resources\PublicApi\RecordResource;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\ApiTenantCustomer;
use App\Models\Platform\ApiTenantEvent;
use App\Models\Platform\ApiTenantRecord;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Everything a tenant keeps with the Records add-on, as one JSON document streamed in pages: the right of
 * access of its end customers. Phone and email are decrypted for this body only, and the export is logged.
 */
final class ExportTenantRecordsAction
{
    public function __invoke(ApiTenant $tenant, ?int $actorId = null, ?string $ip = null): StreamedResponse
    {
        ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => 'records_exported', 'actor_user_id' => $actorId, 'ip' => $ip]);

        return response()->stream(static function () use ($tenant): void {
            echo '{"customers":[';
            $first = true;
            ApiTenantCustomer::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->orderBy('id')
                ->lazyById(500)->each(static function (ApiTenantCustomer $customer) use (&$first): void {
                    echo ($first ? '' : ','), json_encode(CustomerResource::of($customer), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                    $first = false;
                });
            echo '],"records":[';
            $first = true;
            ApiTenantRecord::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->orderBy('id')
                ->lazyById(500)->each(static function (ApiTenantRecord $record) use (&$first): void {
                    echo ($first ? '' : ','), json_encode(RecordResource::of($record), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                    $first = false;
                });
            echo ']}';
        }, 200, ['Content-Type' => 'application/json', 'Content-Disposition' => 'attachment; filename="records-'.$tenant->slug.'.json"', 'Cache-Control' => 'no-store']);
    }
}
