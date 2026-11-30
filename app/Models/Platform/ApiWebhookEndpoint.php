<?php

declare(strict_types=1);

namespace App\Models\Platform;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * A URL of a tenant that receives the events it subscribed to, in one environment. The secret is
 * encrypted with APP_KEY, never hashed: signing needs the secret itself. After a rotation the
 * previous secret signs too, for 24 hours.
 *
 * @property Carbon|null $api_version
 * @property Carbon|null $previous_secret_expires_at
 */
class ApiWebhookEndpoint extends Model
{
    use BelongsToApiTenant;

    public const string ACTIVE = 'active';

    public const string DISABLED = 'disabled';

    protected $fillable = [
        'public_id', 'api_tenant_id', 'environment', 'url', 'description', 'secret_encrypted', 'secret_prefix',
        'previous_secret_encrypted', 'previous_secret_expires_at', 'events', 'api_version', 'status', 'disabled_reason', 'consecutive_failures',
    ];

    protected $hidden = ['secret_encrypted', 'previous_secret_encrypted'];

    /** @return HasMany<ApiWebhookDelivery, $this> */
    public function deliveries(): HasMany
    {
        return $this->hasMany(ApiWebhookDelivery::class, 'endpoint_id');
    }

    public function isActive(): bool
    {
        return $this->status === self::ACTIVE;
    }

    public function listensTo(string $type): bool
    {
        return in_array($type, (array) $this->events, true);
    }

    /** @return list<string> the secrets that sign a delivery now: the current one, then the previous one while it overlaps */
    public function signingSecrets(): array
    {
        $previous = $this->previous_secret_expires_at?->isFuture() === true ? $this->previous_secret_encrypted : null;

        return array_values(array_filter([(string) $this->secret_encrypted, (string) $previous], static fn (string $secret): bool => $secret !== ''));
    }

    #[Override]
    protected static function booted(): void
    {
        static::creating(function (self $endpoint): void {
            $endpoint->public_id ??= 'whe_'.Str::ulid();
        });
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'secret_encrypted' => 'encrypted',
            'previous_secret_encrypted' => 'encrypted',
            'previous_secret_expires_at' => 'datetime',
            'events' => 'array',
            'api_version' => 'date:Y-m-d',
            'consecutive_failures' => 'integer',
        ];
    }
}
