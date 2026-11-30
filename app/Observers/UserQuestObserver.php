<?php

declare(strict_types=1);

namespace App\Observers;

use App\Events\Gamification\QuestCompleted;
use App\Models\UserQuest;

final class UserQuestObserver
{
    public function updated(UserQuest $userQuest): void
    {
        // If quest was just completed (completed_at changed), dispatch event
        if ($userQuest->wasChanged('completed_at') && $userQuest->completed_at !== null) {
            event(new QuestCompleted($userQuest));
        }
    }
}
