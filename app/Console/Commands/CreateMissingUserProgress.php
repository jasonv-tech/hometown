<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use App\Models\UserProgress;
use App\Models\UserQuest;
use Illuminate\Console\Command;

class CreateMissingUserProgress extends Command
{
    protected $signature = 'gamification:init';

    protected $description = 'Create missing user progress and quests for existing users';

    public function handle(): int
    {
        $this->info('Creating missing user progress and quests...');

        $usersWithoutProgress = User::whereDoesntHave('progress')->get();
        $bar = $this->output->createProgressBar(count($usersWithoutProgress));

        foreach ($usersWithoutProgress as $user) {
            // Create progress
            UserProgress::create([
                'user_id' => $user->id,
                'level' => 1,
                'xp' => 0,
                'xp_to_next_level' => 100,
                'selected_profession' => null,
            ]);

            // Create quests for contractors
            if ($user->is_contractor === true) {
                $this->createInitialQuests($user);
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("Created progress for {$usersWithoutProgress->count()} users!");

        return 0;
    }

    private function createInitialQuests(User $user): void
    {
        $quests = [
            [
                'quest_id' => 'complete_profile',
                'title' => 'Complete Your Profile',
                'description' => 'Fill out your profile information to help clients find you',
                'xp_reward' => 50,
                'difficulty' => 'easy',
            ],
            [
                'quest_id' => 'first_listing',
                'title' => 'Create Your First Service Listing',
                'description' => 'Add a service you offer to attract clients',
                'xp_reward' => 100,
                'difficulty' => 'medium',
            ],
            [
                'quest_id' => 'set_availability',
                'title' => 'Set Your Availability',
                'description' => 'Configure your working hours and days',
                'xp_reward' => 75,
                'difficulty' => 'easy',
            ],
            [
                'quest_id' => 'first_project',
                'title' => 'Complete Your First Project',
                'description' => 'Successfully complete a project with a client',
                'xp_reward' => 200,
                'difficulty' => 'hard',
            ],
        ];

        foreach ($quests as $questData) {
            UserQuest::firstOrCreate(
                ['user_id' => $user->id, 'quest_id' => $questData['quest_id']],
                $questData
            );
        }
    }
}
