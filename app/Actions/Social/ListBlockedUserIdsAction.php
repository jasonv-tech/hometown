<?php

declare(strict_types=1);

namespace App\Actions\Social;

use App\Models\Social\UserBlock;
use App\Models\User;
use App\Support\Typed;

/** Ids the viewer must not see in the feed: anyone they blocked, plus */
final class ListBlockedUserIdsAction
{
    /**
     * Ids the viewer must not see in the feed: anyone they blocked, plus
     * anyone who blocked them. Returns an empty list for guests.
     *
     * @return list<int>
     */
    public function execute(?User $viewer): array
    {
        if (! $viewer instanceof User) {
            return [];
        }

        return array_values(array_map(Typed::int(...), UserBlock::query()
            ->where('blocker_id', $viewer->id)
            ->pluck('blocked_id')
            ->merge(
                UserBlock::query()
                    ->where('blocked_id', $viewer->id)
                    ->pluck('blocker_id')
            )
            ->unique()
            ->all()));
    }
}
