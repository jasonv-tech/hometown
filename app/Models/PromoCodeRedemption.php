<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

class PromoCodeRedemption extends AbstractModel
{
    use BelongsToUser;

    protected $fillable = [
        'promo_code_id', 'user_id', 'free_days', 'granted_until',
    ];

    /** @return BelongsTo<PromoCode, $this> */
    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'free_days' => 'integer',
            'granted_until' => 'datetime',
        ];
    }
}
