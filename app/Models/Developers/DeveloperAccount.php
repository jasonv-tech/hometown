<?php

declare(strict_types=1);

namespace App\Models\Developers;

use App\Enums\Developers\DeveloperStatus;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasPublicId;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Override;

/**
 * A company or person who builds for Hometown: its Estimate API account, its sandbox business, its revenue share
 * and the Stripe account it is paid to.
 *
 * @property int $id
 * @property string $public_id
 * @property string $name
 * @property string $slug
 * @property string $contact_email
 * @property DeveloperStatus $status
 * @property int $revenue_share_bps
 * @property Carbon|null $share_waived_until
 * @property string|null $stripe_connect_account_id
 * @property int|null $sandbox_company_id
 * @property int|null $sandbox_user_id
 * @property Carbon|null $sandbox_expires_at
 * @property int|null $api_tenant_id
 * @property string|null $terms_version
 * @property Carbon|null $terms_accepted_at
 */
class DeveloperAccount extends Model
{
    use BelongsToTenant;
    use HasPublicId;
    use SoftDeletes;

    public const string PUBLIC_ID_PREFIX = 'dev_';

    protected $fillable = [
        'public_id', 'name', 'slug', 'contact_email', 'status', 'revenue_share_bps', 'share_waived_until', 'stripe_connect_account_id',
        'sandbox_company_id', 'sandbox_user_id', 'sandbox_expires_at', 'api_tenant_id', 'terms_version', 'terms_accepted_at',
    ];

    /** @return HasMany<DeveloperMember, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(DeveloperMember::class);
    }

    /** @return HasMany<PluginSubmission, $this> */
    public function submissions(): HasMany
    {
        return $this->hasMany(PluginSubmission::class);
    }

    /** The share Hometown keeps of a sale made by the given day (today when none), zero while it is waived. */
    public function shareBps(?CarbonInterface $on = null): int
    {
        $day = $on ?? now();

        return $this->share_waived_until !== null && $this->share_waived_until->endOfDay()->gte($day) ? 0 : $this->revenue_share_bps;
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'status' => DeveloperStatus::class, 'revenue_share_bps' => 'integer', 'share_waived_until' => 'date',
            'sandbox_expires_at' => 'date', 'terms_accepted_at' => 'datetime',
        ];
    }
}
