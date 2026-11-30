<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\OnboardingProgress;
use App\Models\QuestDefinition;
use App\Models\User;
use App\Models\UserProgress;
use App\Models\UserQuest;
use App\Models\UserRank;

/**
 * What a new account starts with: its XP progress and, for a contractor, the starter quests, the business (inactive
 * until the team approves it, so it is never matched before review), onboarding and the first rank.
 */
final readonly class StartAccountAction
{
    public function execute(User $user, string $businessName): void
    {
        UserProgress::query()->firstOrCreate(['user_id' => $user->id], ['level' => 1, 'xp' => 0, 'xp_to_next_level' => 100]);
        if ($user->is_contractor !== true) {
            return;
        }

        // Onboarding quests start under way; the rest wait their turn.
        foreach (QuestDefinition::query()->get() as $quest) {
            UserQuest::query()->create([
                'user_id' => $user->id,
                'quest_definition_id' => $quest->id,
                'status' => $quest->category === 'onboarding' ? 'in_progress' : 'locked',
                'progress' => 0,
            ]);
        }

        $user->companies()->create(['name' => trim($businessName), 'service_area' => null, 'service_radius_km' => 10, 'is_active' => false]);
        OnboardingProgress::query()->create([
            'user_id' => $user->id,
            'profile_type' => 'contractor',
            'onboarding_type' => 'initial',
            'current_screen' => 0,
            'founding_progress' => 0,
            'is_completed' => false,
        ]);
        UserRank::query()->create([
            'user_id' => $user->id,
            'rank' => 'INITIATE',
            'rank_level' => 1,
            'total_earnings' => 0,
            'jobs_completed' => 0,
            'homie_message' => "Let's see what you've got.",
        ]);
    }
}
