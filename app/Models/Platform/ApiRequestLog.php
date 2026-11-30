<?php

declare(strict_types=1);

namespace App\Models\Platform;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * The bodies of one API request, kept for the tenant's retention so the owner can read what was sent and
 * answered. Images are stored as their hash, type and size; nothing sent to the model is ever kept.
 *
 * @property int $api_request_id
 * @property int $api_tenant_id
 * @property string $path
 * @property array<array-key, mixed>|null $request_body
 * @property array<array-key, mixed>|null $response_body
 * @property Carbon $expires_at
 * @property Carbon|null $created_at
 */
class ApiRequestLog extends Model
{
    use BelongsToApiTenant;

    public const UPDATED_AT = null;

    protected $fillable = ['api_request_id', 'api_tenant_id', 'path', 'request_body', 'response_body', 'expires_at'];

    /** @return BelongsTo<ApiRequest, $this> */
    public function request(): BelongsTo
    {
        return $this->belongsTo(ApiRequest::class, 'api_request_id');
    }

    #[Override]
    protected function casts(): array
    {
        return ['request_body' => 'array', 'response_body' => 'array', 'expires_at' => 'datetime'];
    }
}
