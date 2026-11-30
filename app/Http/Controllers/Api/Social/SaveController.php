<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Social;

use App\Http\Controllers\Controller;
use App\Models\Social\FeedPost;
use App\Models\Social\PostSave;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SaveController extends Controller
{
    public function save(Request $request, FeedPost $post): JsonResponse
    {
        PostSave::firstOrCreate([
            'user_id' => $this->actor($request)->id,
            'feed_post_id' => $post->id,
        ]);

        return response()->json(['saved' => true]);
    }

    public function unsave(Request $request, FeedPost $post): JsonResponse
    {
        PostSave::query()
            ->where('user_id', $this->actor($request)->id)
            ->where('feed_post_id', $post->id)
            ->delete();

        return response()->json(['saved' => false]);
    }

    public function index(Request $request): JsonResponse
    {
        $viewer = $this->actor($request);

        $savedIds = PostSave::query()
            ->where('user_id', $viewer->id)
            ->orderByDesc('id')
            ->pluck('feed_post_id');

        $page = FeedPost::query()
            ->whereIn('id', $savedIds)
            // A post rejected after it was saved is gone for everyone but its author.
            ->where(fn (Builder $q): Builder => $q->approved()->orWhere('author_id', $viewer->id))
            ->with(FeedPost::asACard())
            ->orderByRaw('FIELD(id, '.($savedIds->isEmpty() ? '0' : $savedIds->implode(',')).')')
            ->paginate(20);

        $page->getCollection()->transform(function (FeedPost $post) use ($viewer): FeedPost {
            $post->setAttribute('reactions', $post->reactionCounts());
            $post->setAttribute('my_reaction', $post->userReaction($viewer));

            return $post;
        });

        return response()->json($page);
    }
}
