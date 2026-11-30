<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Moderation\UserStrike;
use App\Models\Moderation\UserSuspension;
use App\Support\Typed;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Strikes and suspensions from moderation, and whether the account may post in public. */
trait AnswersForItsConduct
{
    private ?UserSuspension $suspension = null;

    private bool $suspensionRead = false;

    /** @return HasMany<UserStrike, $this> */
    public function strikes(): HasMany
    {
        return $this->hasMany(UserStrike::class);
    }

    /** @return HasMany<UserSuspension, $this> */
    public function suspensions(): HasMany
    {
        return $this->hasMany(UserSuspension::class);
    }

    /** Read once per request: posting checks it on every item. */
    public function activeSuspension(): ?UserSuspension
    {
        if (! $this->suspensionRead) {
            $this->suspension = $this->suspensions()->active()->latest('id')->first();
            $this->suspensionRead = true;
        }

        return $this->suspension;
    }

    public function isSuspended(): bool
    {
        return $this->activeSuspension() instanceof UserSuspension;
    }

    public function isPermanentlyBlocked(): bool
    {
        $s = $this->activeSuspension();

        return $s instanceof UserSuspension && $s->isPermanent();
    }

    public function canPostPublicly(): bool
    {
        if ($this->isSuspended()) {
            return false;
        }

        // Publishing needs a verified email.
        return $this->is_active === true && $this->hasVerifiedEmail();
    }

    public function activeStrikePoints(): int
    {
        return Typed::int($this->strikes()->active()->sum('points'));
    }
}
