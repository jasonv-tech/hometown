<?php

declare(strict_types=1);

namespace App\Actions\Social;

use App\Models\Social\FeedPost;
use App\Models\Social\UserFollow;
use App\Models\User;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Pagination\CursorPaginator;

final readonly class ReadTimelineAction
{
    public function __construct(
        private ListBlockedUserIdsAction $listBlockedUserIdsAction,
    ) {}

    /** @return CursorPaginator<int, FeedPost> */
    public function execute(User $viewer, ?string $cursor = null, int $perPage = 20): CursorPaginator
    {
        $followedIds = UserFollow::query()
            ->where('follower_id', $viewer->id)
            ->pluck('followed_id');

        return FeedPost::query()
            ->published()
            ->publiclyReady($viewer)
            ->where(function (QueryBuilder $q) use ($viewer, $followedIds): void {
                $q->where('author_id', $viewer->id)
                    ->orWhereIn('author_id', $followedIds);
            })
            ->whereNotIn('author_id', $this->listBlockedUserIdsAction->execute($viewer))
            ->with(FeedPost::asACard())
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->cursorPaginate($perPage, ['*'], 'cursor', $cursor);
    }
}
