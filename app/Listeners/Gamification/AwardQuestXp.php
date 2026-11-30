<?php

declare(strict_types=1);

namespace App\Listeners\Gamification;

use App\Actions\Gamification\AwardXpAction;
use App\Enums\XpSource;
use App\Events\Gamification\QuestCompleted;

/**
 * Grants XP for a completed quest via the canonical AwardXpAction so the
 * ledger, UserProgress cache and rank tier all move atomically.
 */
final readonly class AwardQuestXp
{
    public function __construct(
        private AwardXpAction $awardXp,
    ) {}

    public function handle(QuestCompleted $event): void
    {
        $questDefinition = $event->userQuest->questDefinition;
        $user = $event->userQuest->user;
        if ($questDefinition === null || $user === null) {
            return;
        }

        $amount = (int) ($questDefinition->xp_value ?? 0);
        if ($amount <= 0) {
            return;
        }

        $this->awardXp->execute(
            $user,
            XpSource::QuestCompleted,
            $amount,
            [
                'source_id' => (string) $event->userQuest->id,
                'description' => "Quest: {$questDefinition->title}",
            ],
        );
    }
}
