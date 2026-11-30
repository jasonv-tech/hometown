<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Badge;
use Illuminate\Database\Seeder;

class BadgeSeeder extends Seeder
{
    public function run(): void
    {
        $badges = [
            // STARTER BADGES (Bronze Tier)
            ['code' => 'first_steps', 'name' => '🎮 First Steps', 'description' => "Welcome to your journey! You've taken your first step.", 'icon' => '🎮', 'xp_reward' => 10],
            ['code' => 'profile_complete', 'name' => '👤 Identity Forged', 'description' => 'Your profile is complete. The world knows who you are!', 'icon' => '👤', 'xp_reward' => 25],
            ['code' => 'first_chat', 'name' => '💬 Conversation Starter', 'description' => "You've initiated your first conversation with the AI.", 'icon' => '💬', 'xp_reward' => 15],
            ['code' => 'specialty_chosen', 'name' => '⚡ Path Chosen', 'description' => "You've selected your specialty. Your destiny awaits!", 'icon' => '⚡', 'xp_reward' => 30],

            // WARRIOR BADGES (Silver Tier)
            ['code' => 'first_appointment', 'name' => '⚔️ First Victory', 'description' => 'Your first appointment completed! The journey begins.', 'icon' => '⚔️', 'xp_reward' => 50],
            ['code' => 'appointments_5', 'name' => '🛡️ Rising Warrior', 'description' => "5 appointments completed. You're gaining momentum!", 'icon' => '🛡️', 'xp_reward' => 100],
            ['code' => 'perfect_rating', 'name' => '⭐ Perfectionist', 'description' => 'Received a 5-star rating. Excellence recognized!', 'icon' => '⭐', 'xp_reward' => 75],
            ['code' => 'fast_responder', 'name' => '⚡ Lightning Response', 'description' => 'Responded to 10 messages within 1 hour. Speed matters!', 'icon' => '⚡', 'xp_reward' => 40],

            // MASTER BADGES (Gold Tier)
            ['code' => 'appointments_10', 'name' => '🏆 Proven Master', 'description' => "10 appointments completed. You're a true professional!", 'icon' => '🏆', 'xp_reward' => 200],
            ['code' => 'appointments_25', 'name' => '👑 Elite Contractor', 'description' => "25 appointments! You're in the top tier.", 'icon' => '👑', 'xp_reward' => 500],
            ['code' => 'revenue_1000', 'name' => '💰 Money Maker', 'description' => 'Earned $1,000 on the platform. Financial success!', 'icon' => '💰', 'xp_reward' => 300],
            ['code' => 'ratings_master', 'name' => '🌟 Star Collector', 'description' => 'Maintained 4.8+ rating across 10+ appointments.', 'icon' => '🌟', 'xp_reward' => 250],

            // LEGENDARY BADGES (Diamond Tier)
            ['code' => 'appointments_50', 'name' => '💎 Legendary Contractor', 'description' => "50 appointments! You're a platform legend!", 'icon' => '💎', 'xp_reward' => 1000],
            ['code' => 'revenue_5000', 'name' => '🚀 Business Tycoon', 'description' => '$5,000 earned! You\'re building an empire.', 'icon' => '🚀', 'xp_reward' => 750],
            ['code' => 'perfect_month', 'name' => '🔥 Flawless Month', 'description' => '30 days with 5-star ratings only. Unstoppable!', 'icon' => '🔥', 'xp_reward' => 1500],

            // SPECIAL ACHIEVEMENTS
            ['code' => 'early_bird', 'name' => '🌅 Early Bird', 'description' => 'Completed 5 appointments before 9 AM. Dedication!', 'icon' => '🌅', 'xp_reward' => 100],
            ['code' => 'night_owl', 'name' => '🦉 Night Owl', 'description' => 'Completed 5 appointments after 8 PM. Flexibility!', 'icon' => '🦉', 'xp_reward' => 100],
            ['code' => 'weekend_warrior', 'name' => '📅 Weekend Warrior', 'description' => '10 weekend appointments completed. Committed!', 'icon' => '📅', 'xp_reward' => 150],
            ['code' => 'chat_master', 'name' => '💯 Communication Expert', 'description' => 'Sent 100+ messages. You love to communicate!', 'icon' => '💯', 'xp_reward' => 80],
            ['code' => 'all_quests_complete', 'name' => '🎖️ Quest Master', 'description' => "All quests completed. You've mastered everything!", 'icon' => '🎖️', 'xp_reward' => 2000],
        ];

        foreach ($badges as $b) {
            Badge::updateOrCreate(['code' => $b['code']], $b);
        }
    }
}
