<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\StoresItsEmailLowercase;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

/**
 * A customer synced from the mobile app's offline CRM. Scoped per user, with
 * last-write-wins via `updated_at_ms`. Kept separate from the web {@see Customer}
 * (CRM) model so the two schemas can evolve independently.
 */
class AppCustomer extends AbstractModel
{
    use BelongsToUser;
    use HasPublicId;
    use SoftDeletes;
    use StoresItsEmailLowercase;

    public const string PUBLIC_ID_PREFIX = 'cus_';

    protected $table = 'app_customers';

    protected $fillable = [
        'user_id', 'client_id',
        'first_name', 'last_name', 'phone', 'email', 'address',
        'lat', 'lng', 'notes', 'sms_opt_out', 'updated_at_ms',
    ];

    /** @return HasMany<AppJob, $this> */
    public function jobs(): HasMany
    {
        return $this->hasMany(AppJob::class);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lng' => 'float',
            'sms_opt_out' => 'boolean',
            'updated_at_ms' => 'integer',
        ];
    }
}
