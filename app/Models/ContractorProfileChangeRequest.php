<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToReviewer;
use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Pending profile-edit diffs from already-verified contractors. More in
 * docs/internal/audit/ContractorProfileChangeRequest.md.
 */
class ContractorProfileChangeRequest extends Model
{
    use BelongsToReviewer;
    use BelongsToUser;

    public const string STATUS_PENDING = 'pending';

    public const string STATUS_APPROVED = 'approved';

    public const string STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'user_id',
        'target_table',
        'target_id',
        'field_diffs',
        'status',
        'requested_at',
        'reviewed_at',
        'reviewed_by',
        'rejection_reason',
        'applied_at',
    ];

    #[Override]
    protected function casts(): array
    {
        return [
            'field_diffs' => 'array',
            'requested_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'applied_at' => 'datetime',
        ];
    }
}
