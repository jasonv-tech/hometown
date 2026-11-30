<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Override;

/**
 * A magic link the contractor sends so a customer can upload photos.
 */
class AppMagicLink extends AbstractModel
{
    use BelongsToUser;

    protected $table = 'app_magic_links';

    protected $fillable = [
        'user_id', 'app_customer_id', 'token', 'note',
        'photo_urls', 'expires_at', 'used_at',
    ];

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'photo_urls' => 'array',
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }
}
