<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\QuestDefinition;
use App\Models\User;
use App\Models\UserQuest;
use App\Support\Typed;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;

class FixUserQuests extends Command
{
    protected $signature = 'quests:fix {--force : Delete all existing quests and recreate them}';

    protected $description = 'Fix user quests to use quest_definitions table properly';

    private int $created = 0;

    private int $updated = 0;

    private int $deleted = 0;

    public function handle(): int
    {
        $this->info('Starting quest fix process...');

        $questDefinitions = QuestDefinition::all();

        if ($questDefinitions->isEmpty()) {
            $this->error('No quest definitions found! Please run the QuestDefinitionSeeder first.');

            return 1;
        }

        $this->info("Found {$questDefinitions->count()} quest definitions");

        // Get all contractor users
        $contractors = User::where('is_contractor', true)->get();
        $this->info("Found {$contractors->count()} contractor users");

        foreach ($contractors as $user) {
            $this->fixQuestsOf($user, $questDefinitions);
        }

        $this->newLine();
        $this->info('✅ Quest fix complete!');
        $this->info("  Created: {$this->created} quests");
        $this->info("  Updated: {$this->updated} quests");
        $this->info("  Deleted: {$this->deleted} quests");

        return 0;
    }

    /**
     * One contractor's quests: every definition they lack created, and the old quests with no definition matched to
     * one, or deleted; with --force, all of them made again.
     *
     * @param  Collection<int, QuestDefinition>  $definitions
     */
    private function fixQuestsOf(User $user, Collection $definitions): void
    {
        $this->info("Processing user: {$user->first_name} {$user->last_name} (ID: {$user->id})");
        $force = Typed::given($this->option('force'));
        if ($force) {
            $gone = Typed::int(UserQuest::where('user_id', $user->id)->delete());
            $this->deleted += $gone;
            $this->warn("  Deleted {$gone} old quests");
        }

        $this->createMissingQuests($user, $definitions);

        if (! $force) {
            foreach (UserQuest::where('user_id', $user->id)->whereNull('quest_definition_id')->get() as $old) {
                $this->settleOldQuest($user, $old);
            }
        }
    }

    /** @param  Collection<int, QuestDefinition>  $definitions */
    private function createMissingQuests(User $user, Collection $definitions): void
    {
        $existing = UserQuest::where('user_id', $user->id)->whereNotNull('quest_definition_id')->pluck('quest_definition_id')->all();
        foreach ($definitions->reject(static fn (QuestDefinition $definition): bool => in_array($definition->id, $existing, true)) as $definition) {
            // Onboarding quests start in progress; the rest are locked.
            (new UserQuest)->fill([
                'user_id' => $user->id,
                'quest_definition_id' => $definition->id,
                'status' => $definition->category === 'onboarding' ? 'in_progress' : 'locked',
                'progress' => 0,
            ])->save();
            $this->created++;
            $this->info("  Created quest: {$definition->title}");
        }
    }

    /** An old quest takes the definition with its code, unless the user has that one already; with none, it goes. */
    private function settleOldQuest(User $user, UserQuest $old): void
    {
        $definition = QuestDefinition::where('code', $old->quest_id)->first();
        if ($definition === null) {
            $this->warn("  No definition found for quest_id: {$old->quest_id}, deleting...");
            $old->delete();
            $this->deleted++;

            return;
        }

        if (UserQuest::where('user_id', $user->id)->where('quest_definition_id', $definition->id)->exists()) {
            $old->delete();
            $this->deleted++;
            $this->warn("  Deleted duplicate quest: {$old->quest_id}");

            return;
        }

        $old->update(['quest_definition_id' => $definition->id]);
        $this->updated++;
        $this->info("  Updated quest: {$definition->title}");
    }
}
