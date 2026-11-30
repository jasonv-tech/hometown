<?php

declare(strict_types=1);

namespace App\Actions\Gamification;

use App\Enums\RankTier;
use App\Models\QuestDefinition;
use App\Models\User;
use App\Models\UserProgress;
use App\Models\UserXpEntry;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;

/**
 * Where a pro stands: XP, level, rank tier and the quests under way, the same on the dashboard, the quests page and the
 * brief. The XP is UserProgress.total_xp, healed from the ledger when it lags so an old grant that skipped it still counts.
 */
final readonly class ReadRankAction
{
    /** @return array{level: int, xp_total: int, xp_current_level: int, xp_to_next_level: int, rank: array<string, mixed>, active_quests: list<array<string, mixed>>} */
    public function execute(User $user, ?int $questLimit = null): array
    {
        $xp = $this->totalXp($user);
        $level = max(1, intdiv($xp, 100) + 1);
        $tier = RankTier::fromXp($xp);
        $next = $tier->nextTier();
        $quests = $user->quests()->with('questDefinition')->whereIn('status', ['locked', 'in_progress'])->when($questLimit !== null, static fn (QueryBuilder $query): QueryBuilder => $query->limit((int) $questLimit))->get();
        $rows = [];
        foreach ($quests as $quest) {
            $definition = $quest->questDefinition;
            if ($definition instanceof QuestDefinition) {
                $rows[] = ['id' => $quest->id, 'title' => $definition->title, 'description' => $definition->description, 'xp_reward' => $definition->xp_value, 'status' => $quest->status, 'progress' => $quest->progress ?? 0];
            }
        }

        return [
            'level' => $level, 'xp_total' => $xp, 'xp_current_level' => $xp % 100, 'xp_to_next_level' => 100,
            'rank' => ['tier' => $tier->value, 'level' => $level, 'total_xp' => $xp, 'next_tier' => $next?->value, 'min_xp_for_next' => $next?->minXp(), 'perks' => $tier->perks(), 'next_perks' => $next?->perks() ?? []],
            'active_quests' => $rows,
        ];
    }

    private function totalXp(User $user): int
    {
        $progress = UserProgress::query()->firstOrCreate(['user_id' => $user->id], ['level' => 1, 'xp' => 0, 'xp_to_next_level' => 100, 'total_xp' => 0, 'rank_tier' => RankTier::Initiate->value]);
        $ledger = UserXpEntry::query()->where('user_id', $user->id)->sum('xp_change');
        $ledger = is_numeric($ledger) ? (int) $ledger : 0;

        $cached = (int) ($progress->total_xp ?? 0);
        if ($ledger <= $cached) {
            return $cached;
        }

        $progress->forceFill(['total_xp' => $ledger, 'rank_tier' => RankTier::fromXp($ledger)->value])->save();

        return $ledger;
    }
}
