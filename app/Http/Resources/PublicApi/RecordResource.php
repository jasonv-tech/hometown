<?php

declare(strict_types=1);

namespace App\Http\Resources\PublicApi;

use App\Models\Platform\ApiTenantRecord;

/** A record of a collection as the API returns it: the tenant's id, its payload and the clock that wrote it. */
final class RecordResource
{
    /** @return array<string, mixed> */
    public static function of(ApiTenantRecord $record): array
    {
        return [
            'id' => $record->external_id,
            'object' => 'record',
            'environment' => $record->environment,
            'collection' => $record->collection,
            'payload' => $record->payload === [] ? (object) [] : $record->payload,
            'updated_at_ms' => $record->updated_at_ms,
            'created_at' => $record->created_at?->toIso8601String(),
            'updated_at' => $record->updated_at?->toIso8601String(),
        ];
    }
}
