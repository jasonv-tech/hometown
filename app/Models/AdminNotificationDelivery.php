<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

class AdminNotificationDelivery extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'admin_notification_id',
        'user_id',
        'delivery_type',
        'status',
        'recipient',
        'error_message',
        'sent_at',
    ];

    /** @return BelongsTo<AdminNotification, $this> */
    public function adminNotification(): BelongsTo
    {
        return $this->belongsTo(AdminNotification::class);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }
}
