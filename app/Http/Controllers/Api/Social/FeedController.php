<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Social;

use App\Actions\Social\CommentOnPostAction;
use App\Actions\Social\CreatePostAction;
use App\Actions\Social\ListBlockedUserIdsAction;
use App\Actions\Social\ReadDiscoverFeedAction;
use App\Actions\Social\ReadTimelineAction;
use App\Actions\Social\ReadTrendingPostsAction;
use App\Actions\Social\RecordPostViewAction;
use App\Actions\Social\SharePostAction;
use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Social\FeedPost;
use App\Models\Social\Hashtag;
use App\Models\Social\PostComment;
use App\Models\Social\Reaction;
use App\Models\Social\UserFollow;
use App\Models\User;
use App\Support\Typed;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class FeedController extends Controller
{
    public function __construct(
        private readonly CommentOnPostAction $commentOnPostAction,
        private readonly CreatePostAction $createPostAction,
        private readonly ListBlockedUserIdsAction $listBlockedUserIdsAction,
        private readonly ReadDiscoverFeedAction $readDiscoverFeedAction,
        private readonly ReadTimelineAction $readTimelineAction,
        private readonly ReadTrendingPostsAction $readTrendingPostsAction,
        private readonly RecordPostViewAction $recordPostViewAction,
        private readonly SharePostAction $sharePostAction,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $cursor = Typed::filled($request->query('cursor'));
        $page = match ($request->string('tab', 'following')->toString()) {
            // The before and after browse filters are the discover tab's alone.
            'discover' => $this->readDiscoverFeedAction->execute($this->actor($request), $cursor, category: Typed::filled($request->query('category')), scope: $request->string('scope', 'national')->toString()),
            'trending' => $this->readTrendingPostsAction->execute(),
            default => $this->readTimelineAction->execute($this->actor($request), $cursor),
        };

        return response()->json($page);
    }

    public function show(Request $request, FeedPost $post): JsonResponse
    {
        $viewer = $this->actor($request);
        abort_unless($this->canSee($post, $viewer), 404);
        // Anyone could open a held or rejected post by its number and read it; only its author sees it before it is approved.
        abort_unless($post->isPublishable() || $post->author_id === $viewer->id, 404);
        abort_if(in_array($post->author_id, $this->listBlockedUserIdsAction->execute($viewer), true), 404);
        $this->recordPostViewAction->execute($post, $viewer, hash('sha256', Typed::string($request->ip())));

        return response()->json(['post' => $post->load(FeedPost::asACard()), 'reactions' => $post->reactionCounts(), 'my_reaction' => $post->userReaction($viewer)]);
    }

    public function store(Request $request): JsonResponse
    {
        Validator::validate($request->all(), [
            'body' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'type' => ['sometimes', 'in:post,meme,share,project_share,milestone'],
            'visibility' => ['sometimes', 'in:public,connections,private'],
            'media' => ['sometimes', 'array', 'max:10'],
            // Images up to 10MB; mp4 video up to 200MB raw (the server transcodes
            // to 720p + clamps to 60s, so no on-device compression is needed).
            'media.*' => ['file', 'mimes:jpg,jpeg,png,gif,webp,mp4', $this->checkTheSize(...)],
            // before/after sets + service metadata for the showcase feed
            'before_photos' => ['sometimes', 'array', 'max:10'],
            'before_photos.*' => ['file', 'mimes:jpg,jpeg,png,gif,webp', 'max:10240'],
            'after_photos' => ['sometimes', 'array', 'max:10'],
            'after_photos.*' => ['file', 'mimes:jpg,jpeg,png,gif,webp', 'max:10240'],
            'service_category' => ['sometimes', 'nullable', 'string', 'max:64'],
            'service_title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'city' => ['sometimes', 'nullable', 'string', 'max:255'],
            'state' => ['sometimes', 'nullable', 'string', 'max:64'],
            'app_job_id' => ['sometimes', 'nullable', 'integer'],
        ]);

        $post = $this->createPostAction->execute(
            author: $this->actor($request),
            payload: $request->only(['body', 'type', 'visibility', 'service_category', 'service_title', 'city', 'state', 'app_job_id']),
            uploadedFiles: $this->files($request, 'media'),
            beforeFiles: $this->files($request, 'before_photos'),
            afterFiles: $this->files($request, 'after_photos'),
        );

        return response()->json(['post' => $post], 201);
    }

    public function destroy(Request $request, FeedPost $post): JsonResponse
    {
        abort_unless($post->author_id === $this->actor($request)->id, 403);
        $post->delete();

        return response()->json(['ok' => true]);
    }

    public function comment(Request $request, FeedPost $post): JsonResponse
    {
        Validator::validate($request->all(), ['body' => ['required', 'string', 'max:2000'], 'parent_comment_id' => ['sometimes', 'integer', 'exists:post_comments,id']]);

        $comment = $this->commentOnPostAction->execute(
            author: $this->actor($request),
            post: $post,
            body: $request->string('body')->toString(),
            parentCommentId: $request->filled('parent_comment_id') ? $request->integer('parent_comment_id') : null,
        );

        $this->notifyAuthor(
            post: $post,
            actor: $this->actor($request),
            type: 'post_comment',
            message: mb_substr($request->string('body')->toString(), 0, 120),
        );

        return response()->json([
            'comment' => $comment->load('author:id,first_name,last_name,profile_picture'),
        ], 201);
    }

    public function comments(FeedPost $post): JsonResponse
    {
        $items = PostComment::query()
            ->where('post_id', $post->id)
            ->approved()
            ->with('author:id,first_name,last_name,profile_picture')
            ->orderBy('path')
            ->paginate(50);

        return response()->json($items);
    }

    /**
     * Delete a comment. Allowed for the comment's author OR the post's author
     * (post owners moderate their own threads). Keeps counters in sync.
     */
    public function deleteComment(Request $request, FeedPost $post, PostComment $comment): JsonResponse
    {
        abort_unless($comment->post_id === $post->id, 404);

        $user = $this->actor($request);
        abort_unless(
            $comment->author_id === $user->id || $post->author_id === $user->id,
            403,
        );

        DB::transaction(function () use ($post, $comment): void {
            $parentId = $comment->parent_comment_id;
            $comment->delete();
            if ($post->comments_count > 0) {
                $post->decrement('comments_count');
            }

            $parent = $parentId !== null ? PostComment::query()->find($parentId) : null;
            if ($parent instanceof PostComment && $parent->replies_count > 0) {
                $parent->decrement('replies_count');
            }
        });

        return response()->json(['ok' => true, 'comments_count' => $post->refresh()->comments_count]);
    }

    public function react(Request $request, FeedPost $post): JsonResponse
    {
        Validator::validate($request->all(), ['kind' => 'required|in:'.implode(',', Reaction::KINDS)]);
        $kind = $request->string('kind')->toString();

        $post->react($this->actor($request), $kind);
        $post->forceFill(['reactions_count' => $post->reactions()->count(), 'likes_count' => $post->reactions()->where('kind', 'like')->count()])->save();

        $es = str_starts_with(Typed::string(User::query()->find($post->author_id)?->language, 'en'), 'es');
        $this->notifyAuthor(
            post: $post,
            actor: $this->actor($request),
            type: 'post_reaction',
            message: $es ? 'reaccionó a tu publicación' : 'reacted to your post',
        );

        return response()->json(['reactions' => $post->reactionCounts(), 'my_reaction' => $kind]);
    }

    public function unreact(Request $request, FeedPost $post, string $kind): JsonResponse
    {
        $post->unreact($this->actor($request), $kind);
        $post->forceFill(['reactions_count' => $post->reactions()->count(), 'likes_count' => $post->reactions()->where('kind', 'like')->count()])->save();

        return response()->json(['reactions' => $post->reactionCounts()]);
    }

    public function share(Request $request, FeedPost $post): JsonResponse
    {
        Validator::validate($request->all(), ['commentary' => ['sometimes', 'nullable', 'string', 'max:1000']]);
        $share = $this->sharePostAction->execute($this->actor($request), $post, Typed::filled($request->input('commentary')));

        return response()->json(['share' => $share, 'shares_count' => $post->refresh()->shares_count], 201);
    }

    public function hashtag(Request $request, string $slug): JsonResponse
    {
        $tag = Hashtag::query()->where('slug', $slug)->firstOrFail();

        $viewer = $this->actor($request);
        $posts = $tag->posts()
            ->published()
            ->visibleTo($viewer)
            ->publiclyReady($viewer)
            ->whereNotIn('author_id', $this->listBlockedUserIdsAction->execute($viewer))
            ->with(FeedPost::asACard())
            ->orderByDesc('published_at')
            ->cursorPaginate(20);

        return response()->json(['hashtag' => $tag, 'posts' => $posts]);
    }

    public function trendingHashtags(): JsonResponse
    {
        $items = Hashtag::query()
            ->where('last_used_at', '>=', now()->subDays(14))
            ->orderByDesc('posts_count')
            ->latest('last_used_at')
            ->limit(20)
            ->get();

        return response()->json(['items' => $items]);
    }

    /** A public post, one's own, or a connections-only post of someone the viewer follows. */
    protected function canSee(FeedPost $post, User $viewer): bool
    {
        return match (true) {
            $post->visibility === 'public', $post->author_id === $viewer->id => true,
            $post->visibility === 'connections' => UserFollow::query()->where('follower_id', $viewer->id)->where('followed_id', $post->author_id)->exists(),
            default => false,
        };
    }

    /**
     * Best-effort in-app + push notification to a post's author when someone
     * comments on or reacts to their post. No-op when the actor is the author.
     */
    protected function notifyAuthor(FeedPost $post, User $actor, string $type, string $message): void
    {
        if ($post->author_id === $actor->id) {
            return;
        }

        try {
            Notification::query()->create([
                'sender_id' => $actor->id,
                'receiver_id' => $post->author_id,
                'notifiable_type' => FeedPost::class,
                'notifiable_id' => $post->id,
                'type' => $type,
                'message' => $message,
                'is_read' => false,
                'sent_at' => now(),
            ]);

            // Pushed by NotificationObserver, which waits out quiet hours. A
            // second push from here doubled every like, and sent it at night.
        } catch (Throwable $throwable) {
            Log::warning('[feed] notification failed', ['error' => $throwable->getMessage()]);
        }
    }

    /**
     * Images up to 10MB; mp4 video up to 200MB raw (the server transcodes to 720p and clamps to 60s, so no on-device
     * compression is needed).
     *
     * @param  Closure(string): mixed  $fail
     *
     * @phpcsSuppress SlevomatCodingStandard.Functions.UnusedParameter
     */
    private function checkTheSize(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            return;
        }

        $isVideo = str_starts_with(Typed::string($value->getMimeType()), 'video/') || strtolower($value->getClientOriginalExtension()) === 'mp4';
        if ($value->getSize() > ($isVideo ? 204800 : 10240) * 1024) {
            $fail($isVideo ? 'Video must not be larger than 200MB.' : 'Image must not be larger than 10MB.');
        }

    }

    /** @return list<UploadedFile> */
    private function files(Request $request, string $key): array
    {
        $files = $request->file($key, []);

        return is_array($files) ? array_values(array_filter($files, static fn (mixed $file): bool => $file instanceof UploadedFile)) : [];
    }
}
