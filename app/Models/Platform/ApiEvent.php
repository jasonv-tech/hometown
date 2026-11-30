<?php

declare(strict_types=1);

namespace App\Models\Platform;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * Something that happened to a tenant, kept 30 days. Its body is fixed when it happens, in the
 * tenant's API version, so a redelivery sends the same bytes a receiver would have got the first time.
 *
 * @property array{data: array<string, mixed>} $payload
 * @property Carbon|null $api_version
 * @property Carbon|null $occurred_at
 */
class ApiEvent extends Model
{
    use BelongsToApiTenant;

    public const UPDATED_AT = null;

    protected $fillable = ['public_id', 'api_tenant_id', 'environment', 'type', 'api_version', 'subject_id', 'payload', 'occurred_at'];

    /** @return HasMany<ApiWebhookDelivery, $this> */
    public function deliveries(): HasMany
    {
        return $this->hasMany(ApiWebhookDelivery::class);
    }

    /**
     * What a receiver gets, and what GET /v1/events returns.
     *
     * @return array{id: string, object: string, type: string, api_version: string, environment: string, created_at: string|null, data: array<string, mixed>}
     */
    public function body(): array
    {
        return [
            'id' => $this->public_id,
            'object' => 'event',
            'type' => $this->type,
            'api_version' => (string) $this->api_version?->format('Y-m-d'),
            'environment' => $this->environment,
            'created_at' => $this->occurred_at?->toIso8601String(),
            'data' => $this->payload['data'],
        ];
    }

    #[Override]
    protected static function booted(): void
    {
        static::creating(function (self $event): void {
            $event->public_id ??= 'evt_'.Str::ulid();
        });
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'api_version' => 'date:Y-m-d',
            'payload' => 'array',
            'occurred_at' => 'datetime',
        ];
    }
}
