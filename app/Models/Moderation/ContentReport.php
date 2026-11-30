<?php

declare(strict_types=1);

namespace App\Models\Moderation;

use App\Models\AbstractModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Override;

class ContentReport extends AbstractModel
{
    public const string STATUS_OPEN = 'open';

    public const string STATUS_TRIAGED = 'triaged';

    protected $table = 'content_reports';

    /** @return BelongsTo<User, $this> */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    /** @return MorphTo<Model, $this> */
    public function reportable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<User, $this> */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /** @param  Builder<static>  $q */
    #[Scope]
    protected function open(Builder $q): void
    {
        $q->whereIn('status', [self::STATUS_OPEN, self::STATUS_TRIAGED]);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'is_anonymous' => 'bool',
            'resolved_at' => 'datetime',
        ];
    }
}
