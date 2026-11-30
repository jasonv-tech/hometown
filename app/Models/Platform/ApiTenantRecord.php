<?php

declare(strict_types=1);

namespace App\Models\Platform;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Override;

/**
 * One document of a tenant's collection, kept with the Records add-on. The tenant's own id names it, and
 * updated_at_ms decides which of two writes wins: the later one by the tenant's clock.
 *
 * @property int $api_tenant_id
 * @property string $environment
 * @property string $collection
 * @property string $external_id
 * @property array<array-key, mixed> $payload
 * @property int $updated_at_ms
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ApiTenantRecord extends Model
{
    use BelongsToApiTenant;

    protected $fillable = ['api_tenant_id', 'environment', 'collection', 'external_id', 'payload', 'updated_at_ms'];

    #[Override]
    protected function casts(): array
    {
        return ['payload' => 'array', 'updated_at_ms' => 'integer'];
    }
}
