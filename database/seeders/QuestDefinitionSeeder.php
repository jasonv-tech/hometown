<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\QuestDefinition;
use Illuminate\Database\Seeder;

class QuestDefinitionSeeder extends Seeder
{
    public function run(): void
    {
        $quests = [
            // ONBOARDING QUESTS (Tutorial Island)
            ['code' => 'complete_profile', 'title' => '👤 Forge Your Identity', 'description' => 'Complete your profile to let the world know who you are. Fill in all details.', 'xp_value' => 50, 'difficulty' => 'easy', 'category' => 'onboarding', 'icon' => '👤'],
            ['code' => 'select_specialties', 'title' => '⚡ Choose Your Path', 'description' => 'Select your specialty. This will define your journey ahead.', 'xp_value' => 75, 'difficulty' => 'easy', 'category' => 'onboarding', 'icon' => '⚡'],
            ['code' => 'first_chat', 'title' => '💬 First Words', 'description' => 'Start a conversation with the AI assistant. Your adventure begins!', 'xp_value' => 30, 'difficulty' => 'easy', 'category' => 'onboarding', 'icon' => '💬'],
            ['code' => 'set_availability', 'title' => '📅 Mark Your Calendar', 'description' => "Set your availability on the calendar. Let clients know when you're ready!", 'xp_value' => 40, 'difficulty' => 'easy', 'category' => 'onboarding', 'icon' => '📅'],

            // WARRIOR QUESTS (Your First Battles)
            ['code' => 'first_appointment', 'title' => '⚔️ First Victory', 'description' => 'Complete your first appointment. This is where your legend begins!', 'xp_value' => 100, 'difficulty' => 'medium', 'category' => 'appointments', 'icon' => '⚔️'],
            ['code' => 'appointments_5', 'title' => '🛡️ Rising Warrior', 'description' => "Complete 5 appointments. You're building momentum!", 'xp_value' => 200, 'difficulty' => 'medium', 'category' => 'appointments', 'icon' => '🛡️'],
            ['code' => 'appointments_10', 'title' => '🏆 Proven Champion', 'description' => "Complete 10 appointments. You're becoming a true professional!", 'xp_value' => 400, 'difficulty' => 'medium', 'category' => 'appointments', 'icon' => '🏆'],
            ['code' => 'first_5_star', 'title' => '⭐ Perfection Achieved', 'description' => 'Receive your first 5-star rating. Excellence recognized!', 'xp_value' => 150, 'difficulty' => 'medium', 'category' => 'quality', 'icon' => '⭐'],

            // MASTER QUESTS (Path to Mastery)
            ['code' => 'appointments_25', 'title' => '👑 Elite Status', 'description' => "Complete 25 appointments. You're in the top tier of contractors!", 'xp_value' => 800, 'difficulty' => 'hard', 'category' => 'appointments', 'icon' => '👑'],
            ['code' => 'revenue_1000', 'title' => '💰 First Grand', 'description' => 'Earn your first $1,000 on the platform. Financial success unlocked!', 'xp_value' => 500, 'difficulty' => 'hard', 'category' => 'earnings', 'icon' => '💰'],
            ['code' => 'maintain_4_8_rating', 'title' => '🌟 Consistency Master', 'description' => 'Maintain a 4.8+ rating across 10+ appointments. Quality is your signature!', 'xp_value' => 600, 'difficulty' => 'hard', 'category' => 'quality', 'icon' => '🌟'],
            ['code' => 'chat_expert', 'title' => '💬 Communication Guru', 'description' => 'Send 50 messages to clients. Communication is key to success!', 'xp_value' => 250, 'difficulty' => 'medium', 'category' => 'engagement', 'icon' => '💬'],

            // LEGENDARY QUESTS (Only for the Elite)
            ['code' => 'appointments_50', 'title' => '💎 Legendary Contractor', 'description' => "Complete 50 appointments. You're a platform legend!", 'xp_value' => 2000, 'difficulty' => 'legendary', 'category' => 'appointments', 'icon' => '💎'],
            ['code' => 'revenue_5000', 'title' => '🚀 Business Empire', 'description' => 'Earn $5,000 on the platform. You\'re building an empire!', 'xp_value' => 1500, 'difficulty' => 'legendary', 'category' => 'earnings', 'icon' => '🚀'],
            ['code' => 'perfect_streak', 'title' => '🔥 Unstoppable', 'description' => "Get 10 consecutive 5-star ratings. You're on fire!", 'xp_value' => 3000, 'difficulty' => 'legendary', 'category' => 'quality', 'icon' => '🔥'],

            // SPECIAL QUESTS (Hidden Achievements)
            ['code' => 'early_bird', 'title' => '🌅 Dawn Warrior', 'description' => 'Complete 5 appointments before 9 AM. Dedication to your craft!', 'xp_value' => 200, 'difficulty' => 'medium', 'category' => 'special', 'icon' => '🌅'],
            ['code' => 'night_owl', 'title' => '🦉 Night Hunter', 'description' => 'Complete 5 appointments after 8 PM. Flexibility is your strength!', 'xp_value' => 200, 'difficulty' => 'medium', 'category' => 'special', 'icon' => '🦉'],
            ['code' => 'weekend_warrior', 'title' => '📅 Weekend Dominator', 'description' => 'Complete 10 weekend appointments. Commitment knows no bounds!', 'xp_value' => 300, 'difficulty' => 'medium', 'category' => 'special', 'icon' => '📅'],
            ['code' => 'fast_responder', 'title' => '⚡ Lightning Speed', 'description' => 'Respond to 10 client messages within 10 minutes. Speed matters!', 'xp_value' => 150, 'difficulty' => 'medium', 'category' => 'engagement', 'icon' => '⚡'],
        ];

        foreach ($quests as $q) {
            QuestDefinition::updateOrCreate(['code' => $q['code']], $q);
        }
    }
}
