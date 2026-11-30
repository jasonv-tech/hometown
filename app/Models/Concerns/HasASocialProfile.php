<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Social\ProfileExtra;
use App\Models\Social\ProfilePinnedProject;
use App\Models\Social\UserFollow;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** The public side of an account: its profile, who it follows and who follows it, and its pinned work. */
trait HasASocialProfile
{
    /** @return HasOne<ProfileExtra, $this> */
    public function profileExtra(): HasOne
    {
        return $this->hasOne(ProfileExtra::class);
    }

    /** @return HasMany<UserFollow, $this> */
    public function follows(): HasMany
    {
        return $this->hasMany(UserFollow::class, 'follower_id');
    }

    /** @return HasMany<UserFollow, $this> */
    public function followedBy(): HasMany
    {
        return $this->hasMany(UserFollow::class, 'followed_id');
    }

    /** @return BelongsToMany<self, $this> */
    public function following(): BelongsToMany
    {
        return $this->belongsToMany(
            self::class,
            'user_follows',
            'follower_id',
            'followed_id'
        )->withTimestamps();
    }

    /** @return BelongsToMany<self, $this> */
    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(
            self::class,
            'user_follows',
            'followed_id',
            'follower_id'
        )->withTimestamps();
    }

    /** @return HasMany<ProfilePinnedProject, $this> */
    public function pinnedProjects(): HasMany
    {
        return $this->hasMany(ProfilePinnedProject::class);
    }
}
