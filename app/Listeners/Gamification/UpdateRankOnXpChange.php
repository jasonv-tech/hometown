<?php

declare(strict_types=1);

namespace App\Listeners\Gamification;

use App\Enums\RankTier;
use App\Events\Gamification\XpAwarded;
use App\Models\UserRank;

/**
 * Keeps the legacy UserRank row in sync with the canonical rank tier computed by {@see
 * \App\Actions\Gamification\AwardXpAction}. The action itself is responsible for firing RankAchieved, this listener
 * just mirrors the derived tier onto the old table so any consumer reading UserRank sees fresh data.
 */
final class UpdateRankOnXpChange
{
    public function handle(XpAwarded $event): void
    {
        $user = $event->user->loadMissing('progress');
        $totalXp = (int) ($user->progress->total_xp ?? 0);
        $tier = RankTier::fromXp($totalXp);

        $rankName = strtoupper($tier->value);
        $rankLevel = $tier->level();

        UserRank::updateOrCreate(
            ['user_id' => $user->id],
            [
                'rank' => $rankName,
                'rank_level' => $rankLevel,
                'rank_achieved_at' => now(),
            ],
        );
    }
}
