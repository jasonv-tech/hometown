<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Override;

/**
 * Per-contractor business-line config for the mobile app (Tier 2).
 */
class AppPhoneSetting extends AbstractModel
{
    use BelongsToUser;

    protected $table = 'app_phone_settings';

    protected $fillable = [
        'user_id', 'telnyx_number', 'status', 'greeting',
        'auto_reply', 'vacation_mode', 'forward_to_personal', 'forward_number',
        'inbound_count', 'outbound_count',
    ];

    #[Override]
    protected function casts(): array
    {
        return [
            'auto_reply' => 'boolean',
            'vacation_mode' => 'boolean',
            'forward_to_personal' => 'boolean',
            'inbound_count' => 'integer',
            'outbound_count' => 'integer',
        ];
    }
}
