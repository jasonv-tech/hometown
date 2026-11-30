<?php

declare(strict_types=1);

namespace App\Models\Platform;

use App\Enums\Platform\ApiKeyEnvironment;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Override;

/** A key of a tenant: only its hash is kept; the secret is shown once when it is made. */
class ApiKey extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'public_id', 'api_tenant_id', 'name', 'environment', 'prefix', 'key_hash', 'scopes', 'allowed_cidrs',
        'expires_at', 'last_used_at', 'last_used_ip', 'revoked_at', 'paused_at', 'last_used_country', 'rotated_from_id', 'created_by_user_id',
    ];

    protected $hidden = ['key_hash'];

    /** @return HasMany<ApiKeyEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(ApiKeyEvent::class);
    }

    public function isLive(): bool
    {
        return $this->environment === ApiKeyEnvironment::Live;
    }

    public function allows(string $scope): bool
    {
        return in_array($scope, (array) $this->scopes, true);
    }

    #[Override]
    protected static function booted(): void
    {
        static::creating(function (self $key): void {
            $key->public_id ??= 'key_'.Str::ulid();
        });
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'environment' => ApiKeyEnvironment::class,
            'scopes' => 'array',
            'allowed_cidrs' => 'array',
            'expires_at' => 'datetime',
            'last_used_at' => 'datetime',
            'revoked_at' => 'datetime',
            'paused_at' => 'datetime',
        ];
    }
}
