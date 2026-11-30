<?php

declare(strict_types=1);

namespace App\Services\Social;

use App\Models\Social\UserFollow;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class FollowService
{
    public function follow(User $follower, User $target): UserFollow
    {
        if ($follower->id === $target->id) {
            throw new InvalidArgumentException('Users cannot follow themselves.');
        }

        return DB::transaction(fn (): UserFollow => UserFollow::firstOrCreate([
            'follower_id' => $follower->id,
            'followed_id' => $target->id,
        ]));
    }

    public function unfollow(User $follower, User $target): bool
    {
        return UserFollow::query()
            ->where('follower_id', $follower->id)
            ->where('followed_id', $target->id)
            ->delete() > 0;
    }

    public function isFollowing(User $follower, User $target): bool
    {
        return UserFollow::query()
            ->where('follower_id', $follower->id)
            ->where('followed_id', $target->id)
            ->exists();
    }

    public function followerCount(User $user): int
    {
        return UserFollow::query()->where('followed_id', $user->id)->count();
    }

    public function followingCount(User $user): int
    {
        return UserFollow::query()->where('follower_id', $user->id)->count();
    }
}
