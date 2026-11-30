<?php

declare(strict_types=1);

namespace App\Models\Moderation;

use App\Models\AbstractModel;
use App\Models\Concerns\BelongsToAuthor;
use App\Models\Concerns\HasContent;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

class ModerationEvent extends AbstractModel
{
    use BelongsToAuthor;
    use HasContent;

    public const string ACTION_APPROVED = 'approved';

    public const string ACTION_REJECTED = 'rejected';

    public const string ACTION_FLAGGED = 'flagged_for_review';

    public const string ACTION_OVERRIDE_APPROVE = 'overridden_approve';

    public const string ACTION_OVERRIDE_REJECT = 'overridden_reject';

    public const string SEVERITY_LOW = 'low';

    public const string SEVERITY_MEDIUM = 'medium';

    public const string SEVERITY_HIGH = 'high';

    public const string SEVERITY_CRITICAL = 'critical';

    public const string TYPE_TEXT = 'text';

    public const string TYPE_IMAGE = 'image';

    protected $table = 'moderation_events';

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function isRejected(): bool
    {
        return in_array($this->action, [self::ACTION_REJECTED, self::ACTION_OVERRIDE_REJECT], true);
    }

    public function isApproved(): bool
    {
        return in_array($this->action, [self::ACTION_APPROVED, self::ACTION_OVERRIDE_APPROVE], true);
    }

    public function needsReview(): bool
    {
        return $this->action === self::ACTION_FLAGGED;
    }

    /** @param  Builder<static>  $q */
    #[Scope]
    protected function pending(Builder $q): void
    {
        $q->where('action', self::ACTION_FLAGGED)->whereNull('reviewed_at');
    }

    /** @param  Builder<static>  $q */
    #[Scope]
    protected function rejected(Builder $q): void
    {
        $q->whereIn('action', [self::ACTION_REJECTED, self::ACTION_OVERRIDE_REJECT]);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'classifications' => 'array',
            'flags' => 'array',
            'score' => 'decimal:4',
            'reviewed_at' => 'datetime',
        ];
    }
}
