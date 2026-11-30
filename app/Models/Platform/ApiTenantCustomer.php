<?php

declare(strict_types=1);

namespace App\Models\Platform;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * An end customer of a tenant, kept with the Records add-on. Phone and email are encrypted with APP_KEY;
 * email_hash, the sha256 of the lowercased email, finds one by email without decrypting the rest.
 *
 * @property string $public_id
 * @property int $api_tenant_id
 * @property string $environment
 * @property string $external_id
 * @property string|null $name
 * @property string|null $phone
 * @property string|null $email
 * @property array<string, string|null>|null $address
 * @property string|null $region_code
 * @property string|null $notes
 * @property array<string, string|null>|null $metadata
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ApiTenantCustomer extends Model
{
    use BelongsToApiTenant;

    protected $fillable = [
        'public_id', 'api_tenant_id', 'environment', 'external_id', 'name', 'phone', 'email', 'email_hash',
        'address', 'region_code', 'notes', 'metadata',
    ];

    protected $hidden = ['phone', 'email', 'email_hash'];

    /** @return HasMany<ApiEstimate, $this> */
    public function estimates(): HasMany
    {
        return $this->hasMany(ApiEstimate::class, 'api_tenant_customer_id');
    }

    public static function hashEmail(?string $email): ?string
    {
        return $email === null || $email === '' ? null : hash('sha256', mb_strtolower(trim($email)));
    }

    #[Override]
    protected static function booted(): void
    {
        static::creating(static function (self $customer): void {
            $customer->public_id ??= 'cus_'.Str::ulid();
        });
        static::saving(static function (self $customer): void {
            $customer->email_hash = self::hashEmail(is_string($customer->email) ? $customer->email : null);
        });
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'phone' => 'encrypted',
            'email' => 'encrypted',
            'address' => 'array',
            'metadata' => 'array',
        ];
    }
}
