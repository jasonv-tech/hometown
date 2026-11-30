<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToAppointment;
use App\Models\Concerns\BelongsToRep;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

class CallDraft extends Model
{
    use BelongsToAppointment;
    use BelongsToRep;

    public const string STATUS_PENDING = 'pending';

    public const string STATUS_CONVERTED = 'converted';

    public const string STATUS_DISCARDED = 'discarded';

    protected $fillable = [
        'rep_user_id',
        'status',
        'idempotency_key',
        'customer_user_id',
        'phone_e164',
        'zipcode',
        'service_type',
        'description',
        'suggested_contractor_id',
        'suggested_listing_id',
        'suggested_package_id',
        'selected_slot_start',
        'selected_slot_end',
        'contact_name',
        'contact_email',
        'address_json',
        'snapshot',
        'appointment_id',
        'locked_by_user_id',
        'locked_at',
    ];

    /** @return BelongsTo<User, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function lockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by_user_id');
    }

    public function isLockedByAnotherUser(int $userId): bool
    {
        return $this->locked_by_user_id !== null
            && $this->locked_by_user_id !== $userId
            && $this->locked_at?->gt(now()->subMinutes(15)) === true;
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'selected_slot_start' => 'datetime',
            'selected_slot_end' => 'datetime',
            'locked_at' => 'datetime',
            'address_json' => 'array',
            'snapshot' => 'array',
        ];
    }
}
