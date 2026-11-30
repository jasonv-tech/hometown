<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Records;

use App\Actions\Platform\ActivateRecordsAddonAction;
use App\Enums\Platform\ApiKeyEnvironment;
use App\Models\Platform\ApiTenant;
use App\Support\Typed;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

/** A tenant with the Records add-on on, and the calls its tests make. Needs PlatformHelpers. */
trait RecordsHelpers
{
    /** @return array{0: ApiTenant, 1: string} the tenant and a secret of a key with every scope */
    protected function recordsTenant(ApiKeyEnvironment $env = ApiKeyEnvironment::Live): array
    {
        $tenant = $this->tenant();
        resolve(ActivateRecordsAddonAction::class)($tenant, true);
        [, $secret] = $this->key($tenant->refresh(), $env);

        return [$tenant, $secret];
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return TestResponse<Response>
     */
    protected function createCustomer(string $secret, string $externalId = 'crm-1', array $fields = []): TestResponse
    {
        return $this->api('POST', 'customers', $secret, ['external_id' => $externalId, ...Typed::keyed($fields)]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return TestResponse<Response>
     */
    protected function putRecord(string $secret, string $collection, string $id, array $payload, int $updatedAtMs): TestResponse
    {
        return $this->api('PUT', "records/{$collection}/{$id}", $secret, ['payload' => $payload, 'updated_at_ms' => $updatedAtMs]);
    }
}
