<?php

declare(strict_types=1);

namespace App\Models\Moderation;

use App\Models\AbstractModel;
use App\Models\Concerns\BelongsToUser;
use App\Models\Concerns\HasContent;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Date;
use Override;

class UserStrike extends AbstractModel
{
    use BelongsToUser;
    use HasContent;

    public const string SEVERITY_MINOR = 'minor';

    public const string SEVERITY_MAJOR = 'major';

    public const string SEVERITY_SEVERE = 'severe';

    protected $table = 'user_strikes';

    /** @return BelongsTo<ModerationEvent, $this> */
    public function moderationEvent(): BelongsTo
    {
        return $this->belongsTo(ModerationEvent::class);
    }

    /** @return BelongsTo<User, $this> */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    /** @return BelongsTo<User, $this> */
    public function revoker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    /** @param  Builder<static>  $q */
    #[Scope]
    protected function active(Builder $q): void
    {
        $q->whereNull('revoked_at')
            ->where(function (Builder $q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', Date::now());
            });
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'points' => 'int',
        ];
    }
}
