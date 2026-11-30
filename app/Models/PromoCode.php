<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToOwner;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;

class PromoCode extends AbstractModel
{
    use BelongsToOwner;

    protected $fillable = [
        'code', 'label', 'free_days', 'is_active', 'expires_at',
        'owner_user_id', 'is_referral', 'benefit_kind', 'benefit_credits',
    ];

    /** @return HasMany<PromoCodeRedemption, $this> */
    public function redemptions(): HasMany
    {
        return $this->hasMany(PromoCodeRedemption::class);
    }

    public function isRedeemable(): bool
    {
        return $this->is_active
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'free_days' => 'integer',
            'is_active' => 'boolean',
            'is_referral' => 'boolean',
            'benefit_credits' => 'integer',
            'expires_at' => 'datetime',
        ];
    }
}
