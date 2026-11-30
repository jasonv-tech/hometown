<?php

declare(strict_types=1);

namespace App\Models\Moderation;

use App\Models\AbstractModel;
use App\Models\Concerns\BelongsToUser;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Date;
use Override;

class UserSuspension extends AbstractModel
{
    use BelongsToUser;

    public const string TYPE_TEMPORARY = 'temporary';

    public const string TYPE_PERMANENT = 'permanent';

    protected $table = 'user_suspensions';

    /** @return BelongsTo<UserStrike, $this> */
    public function triggerStrike(): BelongsTo
    {
        return $this->belongsTo(UserStrike::class, 'triggered_by_strike_id');
    }

    /** @return BelongsTo<User, $this> */
    public function lifter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lifted_by');
    }

    public function isActive(): bool
    {
        if ($this->lifted_at !== null) {
            return false;
        }

        return $this->expires_at === null || $this->expires_at->isFuture();
    }

    public function isPermanent(): bool
    {
        return $this->type === self::TYPE_PERMANENT;
    }

    public function remainingSeconds(): ?int
    {
        if ($this->isPermanent() || ($this->expires_at === null)) {
            return null;
        }

        return max(0, (int) ($this->expires_at->diffInSeconds(Date::now(), absolute: false) * -1));
    }

    /** @param  Builder<static>  $q */
    #[Scope]
    protected function active(Builder $q): void
    {
        $q->whereNull('lifted_at')
            ->where(function (Builder $q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', Date::now());
            });
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'expires_at' => 'datetime',
            'lifted_at' => 'datetime',
            'appeal_submitted_at' => 'datetime',
            'appeal_resolved_at' => 'datetime',
        ];
    }
}
