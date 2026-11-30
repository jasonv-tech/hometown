<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;

class AdminNotification extends Model
{
    protected $fillable = [
        'admin_id',
        'type',
        'recipient_type',
        'recipient_ids',
        'subject',
        'message',
        'template',
        'status',
        'total_recipients',
        'sent_count',
        'failed_count',
        'error_log',
        'scheduled_at',
        'sent_at',
    ];

    /** @return BelongsTo<User, $this> */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    /** @return HasMany<AdminNotificationDelivery, $this> */
    public function deliveries(): HasMany
    {
        return $this->hasMany(AdminNotificationDelivery::class);
    }

    /** @param Builder<static> $query */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->where('status', 'pending');
    }

    /** @param Builder<static> $query */
    #[Scope]
    protected function sent(Builder $query): void
    {
        $query->where('status', 'sent');
    }

    /** @param Builder<static> $query */
    #[Scope]
    protected function failed(Builder $query): void
    {
        $query->where('status', 'failed');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'recipient_ids' => 'array',
            'scheduled_at' => 'datetime',
            'sent_at' => 'datetime',
            'total_recipients' => 'integer',
            'sent_count' => 'integer',
            'failed_count' => 'integer',
        ];
    }
}
