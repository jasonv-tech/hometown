<?php

declare(strict_types=1);

namespace App\Services\Social;

use App\Models\Social\ProfileExtra;
use App\Models\Social\ProfileView;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProfileService
{
    public function getOrCreateExtra(User $user): ProfileExtra
    {
        return ProfileExtra::firstOrCreate(['user_id' => $user->id]);
    }

    /** @param  array<string, mixed>  $data */
    public function updateExtra(User $user, array $data): ProfileExtra
    {
        $extra = $this->getOrCreateExtra($user);
        $extra->fill($data);
        $extra->save();

        return $extra;
    }

    /**
     * Record a profile view, rate-limited to 1 per (viewer, target) per hour.
     * Increments the denormalized count atomically.
     */
    public function recordView(User $target, ?User $viewer, ?string $ipHash = null, string $source = 'profile'): void
    {
        $window = Date::now()->subHour();

        $exists = ProfileView::query()
            ->where('viewed_user_id', $target->id)
            ->where('viewed_at', '>=', $window)
            ->where(function (Builder $q) use ($viewer, $ipHash): void {
                if ($viewer instanceof User) {
                    $q->where('viewer_id', $viewer->id);
                } elseif (($ipHash ?? '') !== '') {
                    $q->where('viewer_ip_hash', $ipHash)->whereNull('viewer_id');
                }
            })
            ->exists();

        if ($exists) {
            return;
        }

        DB::transaction(function () use ($target, $viewer, $ipHash, $source): void {
            ProfileView::create([
                'viewer_id' => $viewer?->id,
                'viewed_user_id' => $target->id,
                'viewer_ip_hash' => $ipHash,
                'source' => $source,
                'viewed_at' => Date::now(),
            ]);

            $extra = $this->getOrCreateExtra($target);
            $extra->increment('profile_views_count');
        });
    }

    /**
     * Build a serializable public profile snapshot for the API.
     *
     * @return array<string, mixed>
     */
    public function publicSnapshot(User $user, ?User $viewer = null): array
    {
        $extra = $user->profileExtra;

        return [
            'id' => $user->id,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'display_name' => (Typed::filled(trim(($user->first_name ?? '').' '.($user->last_name ?? ''))) ?? 'User'),
            'profile_picture' => $user->profile_picture,
            'avatar_url' => ($user->profile_picture ?? '') !== ''
                ? Storage::disk('public')->url(($user->profile_picture ?? ''))
                : null,
            'is_contractor' => (bool) $user->is_contractor,
            'verification_status' => $user->is_contractor === true ? $user->contractor_verification_status : null,
            'role' => $user->role,
            'joined_at' => $user->joined_at?->toIso8601String(),
            'extras' => $extra !== null ? [
                'headline' => $extra->headline,
                'bio_long' => $extra->bio_long,
                'cover_path' => $extra->cover_path,
                'pronouns' => $extra->pronouns,
                'location_label' => $extra->location_label,
                'years_experience' => $extra->years_experience,
                'available_for_collab' => (bool) $extra->available_for_collab,
                'social_links' => $extra->social_links,
                'profile_views_count' => $extra->profile_views_count,
            ] : null,
            'counts' => [
                'followers' => resolve(FollowService::class)->followerCount($user),
                'following' => resolve(FollowService::class)->followingCount($user),
                'pinned_projects' => $user->pinnedProjects()->count(),
            ],
            'is_following' => $viewer instanceof User && resolve(FollowService::class)->isFollowing($viewer, $user),
            'is_self' => $viewer instanceof User && $viewer->id === $user->id,
        ];
    }
}
