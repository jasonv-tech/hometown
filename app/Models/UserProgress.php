<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RankTier;
use App\Models\Concerns\BelongsToUser;
use App\Models\Concerns\InteractsWithMeta;
use Override;

class UserProgress extends AbstractModel
{
    use BelongsToUser;
    use InteractsWithMeta;

    protected $table = 'user_progress';

    protected $fillable = [
        'user_id',
        'level',
        'xp',
        'xp_to_next_level',
        'total_xp',
        'rank_tier',
        'selected_profession',
    ];

    public function rankTier(): RankTier
    {
        if ($this->rank_tier !== '') {
            $tier = RankTier::tryFrom($this->rank_tier);
            if ($tier !== null) {
                return $tier;
            }
        }

        return RankTier::fromXp((int) $this->total_xp);
    }

    /**
     * Add XP and check for level up
     */
    public function addXp(int $amount): void
    {
        $this->xp += $amount;

        while ($this->xp >= $this->xp_to_next_level) {
            $this->levelUp();
        }

        $this->save();
    }

    /**
     * Get progress percentage to next level
     */
    public function getProgressPercentage(): float
    {
        if ($this->xp_to_next_level === 0) {
            return 100;
        }

        return ($this->xp / $this->xp_to_next_level) * 100;
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'xp' => 'integer',
            'xp_to_next_level' => 'integer',
            'total_xp' => 'integer',
        ];
    }

    /**
     * Level up the user
     */
    private function levelUp(): void
    {
        $this->xp -= $this->xp_to_next_level;
        $this->level++;
        $this->xp_to_next_level = $this->calculateXpForNextLevel();
    }

    /**
     * Calculate XP required for next level
     */
    private function calculateXpForNextLevel(): int
    {
        // Progressive XP requirement (e.g., 100, 150, 225, 337, etc.)
        return (int) (100 * 1.5 ** ($this->level - 1));
    }
}
