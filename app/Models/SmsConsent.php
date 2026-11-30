<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Override;

class SmsConsent extends AbstractModel
{
    use BelongsToUser;

    protected $fillable = [
        'user_id', 'phone_e164', 'consented_at', 'revoked_at', 'source',
    ];

    #[Override]
    protected function casts(): array
    {
        return [
            'consented_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }
}
