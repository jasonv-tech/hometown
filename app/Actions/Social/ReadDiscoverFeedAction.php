<?php

declare(strict_types=1);

namespace App\Actions\Social;

use App\Models\Social\FeedPost;
use App\Models\User;
use Illuminate\Pagination\CursorPaginator;

/** The "explore before & after" feed. Optionally filtered by service */
final readonly class ReadDiscoverFeedAction
{
    public function __construct(
        private ListBlockedUserIdsAction $listBlockedUserIdsAction,
    ) {}

    /**
     * The "explore before & after" feed. Optionally filtered by service
     * category, and scoped either nationwide (default) or to the viewer's
     * area ("nearby").
     *
     * @param  string|null  $category  Canonical service category slug.
     * @param  string  $scope  'national' (all) or 'local' (viewer's state).
     */
    /** @return CursorPaginator<int, FeedPost> */
    public function execute(
        ?User $viewer = null,
        ?string $cursor = null,
        int $perPage = 20,
        ?string $category = null,
        string $scope = 'national',
    ): CursorPaginator {
        $query = FeedPost::query()
            ->published()
            ->visibleTo($viewer)
            ->publiclyReady($viewer)
            ->whereNotIn('author_id', $this->listBlockedUserIdsAction->execute($viewer))
            ->with(FeedPost::asACard())
            ->orderByDesc('published_at')
            ->orderByDesc('id');

        if (! in_array($category, [null, '', 'all'], true)) {
            $query->where('service_category', $category);
        }

        if ($scope === 'local' && $viewer instanceof User) {
            $state = $viewer->company?->address?->state;
            if (($state ?? '') !== '') {
                $query->where('state', $state);
            }
        }

        return $query->cursorPaginate($perPage, ['*'], 'cursor', $cursor);
    }
}
