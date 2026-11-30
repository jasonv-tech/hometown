<?php

declare(strict_types=1);

namespace App\Models\Platform;

use Illuminate\Database\Eloquent\Model;
use Override;

/** Written once and never changed. */
class ApiTenantEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['api_tenant_id', 'event', 'actor_user_id', 'ip', 'details'];

    #[Override]
    protected function casts(): array
    {
        return ['details' => 'array'];
    }
}
