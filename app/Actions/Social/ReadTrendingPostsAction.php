<?php

declare(strict_types=1);

namespace App\Actions\Social;

use App\Models\Social\FeedPost;
use Illuminate\Pagination\CursorPaginator;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

final class ReadTrendingPostsAction
{
    /** @return CursorPaginator<int, FeedPost> */
    public function execute(int $perPage = 20): CursorPaginator
    {
        $since = Date::now()->subDays(7);

        return FeedPost::query()
            ->published()
            ->publiclyReady()
            ->where('visibility', 'public')
            ->where('published_at', '>=', $since)
            ->with(FeedPost::asACard())
            ->orderByDesc(DB::raw('(reactions_count * 2 + comments_count * 3 + shares_count * 5)'))
            ->orderByDesc('published_at')
            ->cursorPaginate($perPage);
    }
}
