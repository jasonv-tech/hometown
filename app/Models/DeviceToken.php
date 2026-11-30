<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Override;

/**
 * An FCM device token registered by the mobile app for push notifications.
 */
class DeviceToken extends AbstractModel
{
    use BelongsToUser;

    protected $table = 'device_tokens';

    protected $fillable = [
        'user_id', 'fcm_token', 'platform', 'app_version', 'last_seen_at',
    ];

    /**
     * The push tokens of the user's devices.
     *
     * @return list<string>
     */
    public static function tokensOf(int $userId): array
    {
        return array_values(array_filter(self::query()->where('user_id', $userId)->pluck('fcm_token')->all(), is_string(...)));
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
        ];
    }
}
