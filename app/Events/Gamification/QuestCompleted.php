<?php

declare(strict_types=1);

namespace App\Events\Gamification;

use App\Models\UserQuest;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final readonly class QuestCompleted
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public UserQuest $userQuest,
    ) {}
}
