<?php

declare(strict_types=1);

namespace App\Enums;

use App\Support\Typed;

enum RankTier: string
{
    case Initiate = 'initiate';
    case Apprentice = 'apprentice';
    case Journeyman = 'journeyman';
    case Expert = 'expert';
    case Master = 'master';
    case Grandmaster = 'grandmaster';
    case Legendary = 'legendary';
    case Mythic = 'mythic';
    case Ascended = 'ascended';
    case Sovereign = 'sovereign';

    public function minXp(): int
    {
        return match ($this) {
            self::Initiate => 0,
            self::Apprentice => 500,
            self::Journeyman => 1500,
            self::Expert => 3500,
            self::Master => 7000,
            self::Grandmaster => 12000,
            self::Legendary => 20000,
            self::Mythic => 35000,
            self::Ascended => 60000,
            self::Sovereign => 100000,
        };
    }

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }

    /**
     * Derive the tier a user currently qualifies for from their total XP.
     */
    public static function fromXp(int $xp): self
    {
        $xp = max(0, $xp);
        $match = self::Initiate;
        foreach (self::cases() as $tier) {
            if ($xp >= $tier->minXp()) {
                $match = $tier;
            }
        }

        return $match;
    }

    /**
     * The next tier above this one, or null when already at the top.
     */
    public function nextTier(): ?self
    {
        $cases = self::cases();
        $idx = array_search($this, $cases, true);

        return $idx === false || $idx >= count($cases) - 1 ? null : $cases[$idx + 1];
    }

    /**
     * XP needed to reach the next tier, or null when maxed out.
     */
    public function minXpForNext(): ?int
    {
        return $this->nextTier()?->minXp();
    }

    /**
     * Multiplicative boost applied to contractor search scoring, higher rank contractors surface first when ranked
     * against equivalent peers.
     */
    public function priorityBoost(): float
    {
        return match ($this) {
            self::Initiate => 1.00,
            self::Apprentice => 1.05,
            self::Journeyman => 1.10,
            self::Expert => 1.15,
            self::Master => 1.20,
            self::Grandmaster => 1.25,
            self::Legendary => 1.30,
            self::Mythic => 1.35,
            self::Ascended, self::Sovereign => 1.40,
        };
    }

    /**
     * What this tier gets, as the rank card says it: only what the system does,
     * the boost in priorityBoost() when Homie ranks pros for a job.
     *
     * @return array<int, string>
     */
    public function perks(): array
    {
        $boost = (int) round(($this->priorityBoost() - 1) * 100);

        return $boost > 0 ? ["Your rating counts {$boost}% more when Homie picks a pro for a job"] : [];
    }

    /**
     * Slug used by the frontend to pick an icon / color token for this tier.
     */
    public function level(): int
    {
        return Typed::int(array_search($this, self::cases(), true)) + 1;
    }

    public function iconSlug(): string
    {
        return $this->value;
    }
}
