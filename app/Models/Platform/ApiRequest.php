<?php

declare(strict_types=1);

namespace App\Models\Platform;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Override;

/**
 * One call to the API, as it was answered: what the usage, alerts and p95 read.
 *
 * @property int $id
 * @property string $public_id
 * @property int $api_tenant_id
 * @property int|null $api_key_id
 * @property string $environment
 * @property string $method
 * @property string $route
 * @property int $status_code
 * @property string|null $error_code
 * @property int $credits_charged
 * @property int $latency_ms
 * @property string|null $idempotency_key
 * @property Carbon $occurred_at
 */
class ApiRequest extends Model
{
    use BelongsToApiTenant;

    public const UPDATED_AT = null;

    protected $fillable = [
        'public_id', 'api_tenant_id', 'api_key_id', 'environment', 'method', 'route', 'api_version', 'status_code',
        'error_code', 'credits_charged', 'latency_ms', 'ip_hash', 'idempotency_key', 'occurred_at',
    ];

    /** @return HasOne<ApiRequestLog, $this> */
    public function log(): HasOne
    {
        return $this->hasOne(ApiRequestLog::class);
    }

    #[Override]
    protected function casts(): array
    {
        return ['occurred_at' => 'datetime', 'api_version' => 'date:Y-m-d'];
    }
}
