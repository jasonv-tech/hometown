<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\EquipmentInventory;
use App\Models\OnboardingProgress;
use App\Models\UserAchievement;
use App\Models\UserBadge;
use App\Models\UserProgress;
use App\Models\UserQuest;
use App\Models\UserRank;
use App\Models\UserSkill;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** The gamified side of an account: XP progress, quests, achievements, badges, rank, onboarding, skills and equipment. */
trait PlaysTheGame
{
    /** @return HasOne<UserProgress, $this> */
    public function progress(): HasOne
    {
        return $this->hasOne(UserProgress::class);
    }

    /** @return HasMany<UserQuest, $this> */
    public function quests(): HasMany
    {
        return $this->hasMany(UserQuest::class);
    }

    /** @return HasMany<UserAchievement, $this> */
    public function achievements(): HasMany
    {
        return $this->hasMany(UserAchievement::class);
    }

    /** @return HasMany<UserBadge, $this> */
    public function badges(): HasMany
    {
        return $this->hasMany(UserBadge::class);
    }

    /** @return HasOne<OnboardingProgress, $this> */
    public function onboardingProgress(): HasOne
    {
        return $this->hasOne(OnboardingProgress::class);
    }

    /** @return HasOne<OnboardingProgress, $this> */
    public function contractorOnboardingProgress(): HasOne
    {
        return $this->hasOne(OnboardingProgress::class)->where('profile_type', 'contractor');
    }

    /** @return HasOne<UserRank, $this> */
    public function rank(): HasOne
    {
        return $this->hasOne(UserRank::class);
    }

    /** @return HasMany<UserSkill, $this> */
    public function skills(): HasMany
    {
        return $this->hasMany(UserSkill::class);
    }

    /** @return HasMany<EquipmentInventory, $this> */
    public function equipment(): HasMany
    {
        return $this->hasMany(EquipmentInventory::class);
    }
}
