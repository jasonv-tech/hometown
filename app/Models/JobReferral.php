<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToAppointment;
use App\Models\Concerns\HasPublicId;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Date;
use Override;

class JobReferral extends Model
{
    use BelongsToAppointment;
    use HasPublicId;

    public const string PUBLIC_ID_PREFIX = 'ref_';

    public const string STATUS_OPEN = 'open';

    public const string STATUS_CLAIMED = 'claimed';

    public const string STATUS_EXPIRED = 'expired';

    public const string STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'appointment_id',
        'from_user_id',
        'to_user_id',
        'status',
        'reason',
        'commission_bps',
        'expires_at',
        'claimed_at',
        'accepted_at',
        'commission_agreed_at',
        'settlement_status',
    ];

    /** @return BelongsTo<User, $this> */
    public function from(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function to(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }

    /** The job already has a referral nobody answered that has not run out. */
    public static function isOpenFor(int $appointmentId): bool
    {
        return self::query()
            ->where('appointment_id', $appointmentId)
            ->where('status', self::STATUS_OPEN)
            ->where(static fn (QueryBuilder $live): QueryBuilder => $live->whereNull('expires_at')->orWhere('expires_at', '>', Date::now()))
            ->exists();
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN
            && (($this->expires_at === null) || $this->expires_at->isFuture());
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'commission_bps' => 'integer',
            'accepted_at' => 'datetime',
            'commission_agreed_at' => 'datetime',
            'expires_at' => 'datetime',
            'claimed_at' => 'datetime',
        ];
    }
}
