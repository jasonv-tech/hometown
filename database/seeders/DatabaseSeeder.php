<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Contracts\Pricing\TaskRateSeedContract;
use App\Models\QuestDefinition;
use App\Models\User;
use App\Models\UserQuest;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Core gamification seeders (idempotent)
        $this->call([
            BadgeSeeder::class,
            QuestDefinitionSeeder::class,
        ]);

        // What each model costs, so every recorded call has a price (idempotent).
        $this->call(AiModelPriceSeeder::class);

        // The store's first-party plugins and each platform's version policy (idempotent).
        $this->call([PluginSeeder::class, PluginTranslationSeeder::class, BusinessInABoxSeeder::class, AppVersionPolicySeeder::class]);

        // The engine's hours per task. Never touches a row somebody approved.
        resolve(TaskRateSeedContract::class)->seed();

        // Assign quests to all users
        $questCodes = [
            // Onboarding (everyone gets these)
            'complete_profile', 'select_specialties', 'first_chat', 'set_availability',
            // Warrior tier (unlocked as you progress)
            'first_appointment', 'appointments_5', 'appointments_10', 'first_5_star',
            // Master tier
            'appointments_25', 'revenue_1000', 'maintain_4_8_rating', 'chat_expert',
            // Legendary tier
            'appointments_50', 'revenue_5000', 'perfect_streak',
            // Special quests
            'early_bird', 'night_owl', 'weekend_warrior', 'fast_responder',
        ];
        $quests = QuestDefinition::whereIn('code', $questCodes)->get()->keyBy('code');

        // Assign default quests to existing users (idempotent)
        User::query()->chunk(100, function (Collection $users) use ($quests): void {
            foreach ($users as $user) {
                foreach ($quests as $qd) {
                    UserQuest::query()->firstOrCreate(['user_id' => $user->id, 'quest_definition_id' => $qd->id], ['status' => 'locked', 'progress' => 0]);
                }
            }
        });
        // Existing platform seeders (leave as-is)
        $this->call([
            AssignAllSpecialtiesToAdminCompaniesSeeder::class,
        ]);
    }
}
