<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Anomaly;

use App\Models\Platform\ApiKey;
use App\Models\Platform\ApiRequest;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/** Plants api_requests rows for a key, as MeterApiRequest writes them. */
trait AnomalyHelpers
{
    protected function calls(ApiKey $key, int $count, CarbonInterface $at, int $credits = 0, int $status = 200): void
    {
        $rows = [];
        for ($i = 0; $i < $count; $i++) {
            $rows[] = [
                'public_id' => 'req_'.Str::lower(Str::random(24)), 'api_tenant_id' => $key->api_tenant_id, 'api_key_id' => $key->id,
                'environment' => $key->environment->value, 'method' => 'POST', 'route' => 'v1/estimates', 'api_version' => '2026-10-05',
                'status_code' => $status, 'credits_charged' => $credits, 'latency_ms' => 900, 'occurred_at' => $at, 'created_at' => $at,
            ];
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            ApiRequest::withoutGlobalScopes()->insert($chunk);
        }
    }
}
