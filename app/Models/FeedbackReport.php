<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToUser;

class FeedbackReport extends AbstractModel
{
    use BelongsToUser;

    public const string STATUS_OPEN = 'open';

    protected $fillable = [
        'user_id', 'role', 'type', 'message',
        'screenshot_path', 'app_version', 'platform',
        'status', 'admin_notes',
    ];
}
