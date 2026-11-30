<?php

declare(strict_types=1);

namespace App\Models\Platform;

use Illuminate\Database\Eloquent\Model;
use Override;

/** A POST's Idempotency-Key and the first answer given to it, for 24 hours. */
class IdempotencyKey extends Model
{
    use BelongsToApiTenant;

    public const UPDATED_AT = null;

    protected $fillable = ['api_tenant_id', 'idempotency_key', 'request_hash', 'locked_at', 'response_code', 'response_body', 'resource_id'];

    #[Override]
    protected function casts(): array
    {
        return ['locked_at' => 'datetime', 'response_body' => 'array'];
    }
}
