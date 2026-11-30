<?php

declare(strict_types=1);

namespace App\Actions\Gamification;

use App\Enums\RankTier;
use App\Enums\XpSource;
use App\Events\Gamification\XpAwarded;
use App\Models\User;
use App\Models\UserProgress;
use App\Models\UserXpEntry;
use App\Support\Typed;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;

/**
 * Canonical XP grant. Always go through this action, it guarantees the ledger, UserProgress cache, rank_tier column and
 * events stay consistent.
 */
final readonly class AwardXpAction
{
    public function __construct(
        private Dispatcher $events,
    ) {}

    /**
     * Credits the XP once per (user, source, meta.source_id) unless meta.idempotent is false; meta.description names
     * the ledger row.
     *
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed> entry, xp_awarded, total_xp, level, level_up, new_tier and rank_up
     */
    public function execute(User $user, XpSource $source, ?int $amountOverride = null, array $meta = []): array
    {
        $amount = $amountOverride ?? $source->defaultAmount();
        $sourceId = Typed::stringOrNull($meta['source_id'] ?? null);
        $description = Typed::string($meta['description'] ?? $source->label());
        $idempotent = ($meta['idempotent'] ?? true) !== false;

        return DB::transaction(fn (): array => $this->award($user, $source, $amount, $sourceId, $description, $idempotent));
    }

    /** @return array<string, mixed> */
    private function award(User $user, XpSource $source, int $amount, ?string $sourceId, string $description, bool $idempotent): array
    {
        $already = $idempotent && $sourceId !== null ? $this->alreadyAwarded($user, $source, $sourceId) : null;
        if ($already !== null) {
            return $already;
        }

        $entry = UserXpEntry::query()->create([
            'user_id' => $user->id,
            'xp_change' => $amount,
            'source' => $source->value,
            'source_id' => $sourceId,
            'description' => $description,
        ]);

        $progress = UserProgress::firstOrCreate(
            ['user_id' => $user->id],
            [
                'level' => 1,
                'xp' => 0,
                'xp_to_next_level' => 100,
                'total_xp' => 0,
                'rank_tier' => RankTier::Initiate->value,
            ],
        );

        $prevLevel = (int) $progress->level;
        $prevTier = RankTier::tryFrom((string) $progress->rank_tier) ?? RankTier::Initiate;

        $newTier = $this->credit($progress, $amount);
        $rankUp = $newTier !== $prevTier && $newTier->minXp() > $prevTier->minXp();

        $this->events->dispatch(new XpAwarded(user: $user));

        return [
            'entry' => $entry,
            'xp_awarded' => $amount,
            'total_xp' => (int) $progress->total_xp,
            'level' => (int) $progress->level,
            'level_up' => (int) $progress->level > $prevLevel,
            'new_tier' => $rankUp ? $newTier->value : null,
            'rank_up' => $rankUp,
        ];

    }

    /**
     * The running total, never below zero, and the level and rank it reaches. Only positive XP moves the level: a
     * 1-star review lowers the total and the rank, never the level.
     */
    private function credit(UserProgress $progress, int $amount): RankTier
    {
        $progress->total_xp = max(0, (int) $progress->total_xp + $amount);
        if ($amount > 0) {
            $progress->addXp($amount);
            $progress->refresh();
        } else {
            $progress->save();
        }

        $tier = RankTier::fromXp((int) $progress->total_xp);
        if ((string) $progress->rank_tier !== $tier->value) {
            $progress->forceFill(['rank_tier' => $tier->value])->save();
        }

        return $tier;
    }

    /**
     * The same award made before: nothing more is credited, and the standing reads as it is.
     *
     * @return array<string, mixed>|null
     */
    private function alreadyAwarded(User $user, XpSource $source, string $sourceId): ?array
    {
        $existing = UserXpEntry::query()->where('user_id', $user->id)->where('source', $source->value)->where('source_id', $sourceId)->first();
        if ($existing === null) {
            return null;
        }

        $progress = UserProgress::query()->where('user_id', $user->id)->first();

        return ['entry' => $existing, 'xp_awarded' => 0, 'total_xp' => $progress->total_xp ?? 0, 'level' => $progress->level ?? 1, 'level_up' => false, 'new_tier' => null, 'rank_up' => false];
    }
}
