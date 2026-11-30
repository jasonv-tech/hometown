<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Social;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Social\FeedPost;
use App\Models\Social\ProfilePinnedProject;
use App\Models\Social\UserFollow;
use App\Models\User;
use App\Services\Social\FollowService;
use App\Services\Social\ProfileService;
use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Throwable;

class PublicProfileController extends Controller
{
    public function __construct(
        protected ProfileService $profile,
        protected FollowService $follow,
    ) {}

    /**
     * Upload (or replace) the Twitter-style cover banner. Stored on the public disk with an explicit filename
     * (Storage::put, not ->store(), which fails when the dir isn't owned by php-fpm). Mirrors the avatar upload fix.
     */
    public function uploadCover(Request $request): JsonResponse
    {
        Validator::validate($request->all(), [
            'cover' => ['required_without_all:photo,image', 'image', 'mimes:jpeg,png,jpg,webp', 'max:10240'],
            'photo' => ['sometimes', 'image', 'mimes:jpeg,png,jpg,webp', 'max:10240'],
            'image' => ['sometimes', 'image', 'mimes:jpeg,png,jpg,webp', 'max:10240'],
        ]);

        $user = $this->actor($request);
        $file = $request->file('cover') ?? $request->file('photo') ?? $request->file('image');
        abort_unless($file instanceof UploadedFile, 422, 'Choose a picture for the cover.');

        $old = Typed::filled($user->profileExtra?->cover_path);
        if ($old !== null) {
            Storage::disk('public')->delete($old);
        }

        $path = 'covers/'.Str::uuid().'.'.(Typed::filled($file->getClientOriginalExtension()) ?? 'jpg');
        $ok = Storage::disk('public')->put($path, $file->getContent());
        if ($ok === false) {
            return response()->json(['message' => 'Could not save the cover.'], 500);
        }

        $extra = $this->profile->updateExtra(user: $user, data: ['cover_path' => $path]);

        return response()->json([
            'cover_path' => $extra->cover_path,
            'cover_url' => Storage::disk('public')->url($path),
        ]);
    }

    public function show(Request $request, User $user): JsonResponse
    {
        $viewer = $request->user();

        if (($viewer !== null) && $viewer->id !== $user->id) {
            $ipHash = hash('sha256', (string) $request->ip());
            $this->profile->recordView(target: $user, viewer: $viewer, ipHash: $ipHash, source: 'profile');
        }

        return response()->json($this->profile->publicSnapshot($user, $viewer));
    }

    public function updateMine(Request $request): JsonResponse
    {
        Validator::validate($request->all(), [
            'headline' => ['sometimes', 'nullable', 'string', 'max:160'],
            'bio_long' => ['sometimes', 'nullable', 'string', 'max:3000'],
            'pronouns' => ['sometimes', 'nullable', 'string', 'max:32'],
            'location_label' => ['sometimes', 'nullable', 'string', 'max:120'],
            'years_experience' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:80'],
            'available_for_collab' => ['sometimes', 'boolean'],
            'social_links' => ['sometimes', 'nullable', 'array'],
            'social_links.*' => ['sometimes', 'nullable', 'string', 'url', 'max:200'],
        ]);

        $extra = $this->profile->updateExtra(
            user: $this->actor($request),
            data: Typed::keyed($request->only([
                'headline', 'bio_long', 'pronouns', 'location_label',
                'years_experience', 'available_for_collab', 'social_links',
            ]))
        );

        return response()->json(['extra' => $extra->fresh()]);
    }

    public function follow(Request $request, User $user): JsonResponse
    {
        $viewer = $this->actor($request);

        if ($viewer->id === $user->id) {
            return response()->json(['error' => 'cannot_follow_self'], 422);
        }

        $this->follow->follow($viewer, $user);

        try {
            $es = str_starts_with((string) ($user->language ?? 'en'), 'es');
            Notification::create([
                'sender_id' => $viewer->id,
                'receiver_id' => $user->id,
                'notifiable_type' => User::class,
                'notifiable_id' => $viewer->id,
                'type' => 'new_follower',
                'message' => trim(($viewer->first_name ?? '').' '.($viewer->last_name ?? '')).' '
                    .($es ? 'empezó a seguirte.' : 'started following you.'),
                'is_read' => false,
                'sent_at' => now(),
            ]);
            // Pushed by NotificationObserver, which waits out quiet hours. A
            // second push from here doubled every like, and sent it at night.
        } catch (Throwable $throwable) {
            Log::warning('[follow] notification failed', ['error' => $throwable->getMessage()]);
        }

        return response()->json([
            'is_following' => true,
            'followers' => $this->follow->followerCount($user),
        ]);
    }

    public function unfollow(Request $request, User $user): JsonResponse
    {
        $this->follow->unfollow($this->actor($request), $user);

        return response()->json([
            'is_following' => false,
            'followers' => $this->follow->followerCount($user),
        ]);
    }

    public function followers(User $user): JsonResponse
    {
        $list = UserFollow::query()
            ->where('followed_id', $user->id)
            ->with('follower:id,first_name,last_name,profile_picture')
            ->latest('id')
            ->paginate(50);

        return response()->json($list);
    }

    public function following(User $user): JsonResponse
    {
        $list = UserFollow::query()
            ->where('follower_id', $user->id)
            ->with('followed:id,first_name,last_name,profile_picture')
            ->latest('id')
            ->paginate(50);

        return response()->json($list);
    }

    public function posts(Request $request, User $user): JsonResponse
    {
        $viewer = $request->user();
        $isOwner = ($viewer !== null) && $viewer->id === $user->id;

        $items = FeedPost::query()
            ->where('author_id', $user->id)
            // The owner sees their own pending/flagged posts too (so the portfolio never hides work that's still being
            // moderated); other viewers only see approved. More in docs/internal/audit/PublicProfileController.md.
            ->when(
                $isOwner,
                fn (QueryBuilder $q): QueryBuilder => $q->whereIn('moderation_status', [
                    FeedPost::MODERATION_APPROVED,
                    FeedPost::MODERATION_PENDING,
                    FeedPost::MODERATION_FLAGGED,
                    FeedPost::MODERATION_REJECTED,
                ]),
                fn (\Illuminate\Database\Eloquent\Builder $q): QueryBuilder => $q->approved(),
            )
            ->visibleTo($viewer)
            // Full columns + appended before/after photos + media[] so the app
            // gets the same shape as the discover feed (with images + video).
            ->with(FeedPost::asACard(withHashtags: false))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit($request->integer('limit', 30))
            ->get();

        return response()->json(['data' => $items]);
    }

    public function portfolio(User $user): JsonResponse
    {
        $items = ProfilePinnedProject::query()
            ->where('user_id', $user->id)
            ->with(['project'])
            ->orderBy('position')
            ->limit(48)
            ->get();

        return response()->json(['items' => $items]);
    }
}
