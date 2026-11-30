<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Override;

class UserAchievement extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'user_id',
        'achievement_key',
        'title',
        'description',
        'xp_reward',
        'unlocked_at',
    ];

    /**
     * Check if achievement was recently unlocked (within last 24 hours)
     */
    public function isNew(): bool
    {
        return $this->unlocked_at->diffInHours(now()) < 24;
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'unlocked_at' => 'datetime',
        ];
    }
}
