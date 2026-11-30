<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

class ContractorConnection extends Model
{
    use HasPublicId;

    public const string PUBLIC_ID_PREFIX = 'con_';

    public const string STATUS_PENDING = 'pending';

    public const string STATUS_ACCEPTED = 'accepted';

    protected $fillable = [
        'user_id',
        'connected_user_id',
        'status',
        'trust_level',
        'invited_via',
        'note',
        'invite_email',
        'invite_code',
        'invitee_user_id',
        'signup_credited_at',
        'first_job_credited_at',
    ];

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(User::class, 'connected_user_id');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'trust_level' => 'integer',
            'signup_credited_at' => 'datetime',
            'first_job_credited_at' => 'datetime',
        ];
    }
}
