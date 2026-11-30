<?php

declare(strict_types=1);

namespace App\Models\Platform;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Override;

/** An estimate made through the API, kept for the tenant's retention and deleted on request. */
class ApiEstimate extends Model
{
    use BelongsToApiTenant;
    use SoftDeletes;

    protected $fillable = [
        'public_id', 'api_tenant_id', 'api_key_id', 'api_tenant_customer_id', 'environment', 'region_code', 'currency', 'locale', 'locale_fallback',
        'input_kind', 'input_text', 'input_messages', 'input_images', 'input_hash', 'vision_description', 'scope', 'quote',
        'extras', 'unpriced', 'question', 'price_min_cents', 'price_max_cents', 'labor_hours', 'status', 'decline_reason',
        'parent_estimate_id', 'credits_charged', 'model_calls', 'latency_ms', 'idempotency_key', 'metadata', 'expires_at',
    ];

    /** @return BelongsTo<ApiTenantCustomer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(ApiTenantCustomer::class, 'api_tenant_customer_id');
    }

    #[Override]
    protected static function booted(): void
    {
        static::creating(function (self $estimate): void {
            $estimate->public_id ??= 'est_'.Str::ulid();
        });
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'input_messages' => 'array',
            'input_images' => 'array',
            'vision_description' => 'array',
            'scope' => 'array',
            'quote' => 'array',
            'extras' => 'array',
            'unpriced' => 'array',
            'metadata' => 'array',
            'labor_hours' => 'float',
            'price_min_cents' => 'integer',
            'price_max_cents' => 'integer',
            'credits_charged' => 'integer',
            'model_calls' => 'integer',
            'expires_at' => 'datetime',
        ];
    }
}
