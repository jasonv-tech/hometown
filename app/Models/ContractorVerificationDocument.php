<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToReviewer;
use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * One uploaded identity / business document for a contractor (DL, business license, insurance certificate, W-9, etc.).
 * Reviewed by an admin in the verification queue. The contractor user model derives its overall verification_status
 * from the aggregate of these rows.
 */
class ContractorVerificationDocument extends Model
{
    use BelongsToReviewer;
    use BelongsToUser;

    public const string TYPE_ID_FRONT = 'id_front';

    public const string TYPE_ID_BACK = 'id_back';

    public const string TYPE_SELFIE = 'selfie';

    public const string TYPE_PORTFOLIO = 'portfolio';

    public const string STATUS_PENDING = 'pending';

    public const string STATUS_APPROVED = 'approved';

    public const string STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'user_id',
        'type',
        'file_path',
        'original_name',
        'mime_type',
        'size_bytes',
        'status',
        'uploaded_at',
        'reviewed_at',
        'reviewed_by',
        'rejection_reason',
        'uploaded_by_admin_id',
    ];

    #[Override]
    protected function casts(): array
    {
        return [
            'uploaded_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }
}
