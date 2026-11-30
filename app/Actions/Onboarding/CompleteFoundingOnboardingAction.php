<?php

declare(strict_types=1);

namespace App\Actions\Onboarding;

use App\Models\Company;
use App\Models\EquipmentInventory;
use App\Models\OnboardingProgress;
use App\Models\Skill;
use App\Models\SpecialtySubtype;
use App\Models\User;
use App\Models\UserProgress;
use App\Models\UserQuest;
use App\Models\UserSkill;
use App\Models\UserXpEntry;
use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Date;

/**
 * The last onboarding screen: what the pro answered along the way becomes their skills, their trade and their
 * equipment, they earn the founding XP and quest, and a customer who became a pro gets their business switched on.
 */
final readonly class CompleteFoundingOnboardingAction
{
    private const int FOUNDING_XP = 500;

    public function execute(User $user, OnboardingProgress $progress): void
    {
        $subtypeIds = array_values(array_filter(array_map(Typed::int(...), $progress->selected_skills ?? []), static fn (int $id): bool => $id > 0));
        $this->keepSkills($user, $subtypeIds, $progress->skill_experience_levels ?? [], $progress->skill_pricing ?? []);

        $company = $user->companies()->first();
        if ($company instanceof Company && $subtypeIds !== []) {
            $this->settleTheTrade($user, $company, $subtypeIds);
        }

        $this->keepEquipment($user, $progress->vehicles ?? [], $progress->tools ?? []);
        $this->award($user);

        if ($company instanceof Company && $user->is_dual_profile === true) {
            $company->forceFill(['is_active' => true])->save();
        }
    }

    /**
     * @param  list<int>  $subtypeIds
     * @param  array<array-key, mixed>  $levels  experience per subtype id
     * @param  array<array-key, mixed>  $rates  hourly rate per subtype id
     */
    private function keepSkills(User $user, array $subtypeIds, array $levels, array $rates): void
    {
        foreach (SpecialtySubtype::query()->with('specialty')->whereKey($subtypeIds)->get() as $subtype) {
            $skill = Skill::query()->firstOrCreate(['name' => $subtype->name], ['category' => $subtype->specialty->name ?? 'General']);
            $rate = $rates[$subtype->id] ?? null;
            UserSkill::query()->updateOrCreate(['user_id' => $user->id, 'skill_id' => $skill->id], [
                'specialty_subtype_id' => $subtype->id,
                'experience_level' => Typed::filled($levels[$subtype->id] ?? null) ?? 'starter',
                'hourly_rate' => $rate,
                'suggested_rate' => $rate,
                'demand_indicator' => 'medium',
            ]);
        }
    }

    /**
     * The business offers what the pro picked, and its main trade is the first pick's.
     *
     * @param  non-empty-list<int>  $subtypeIds
     */
    private function settleTheTrade(User $user, Company $company, array $subtypeIds): void
    {
        $company->specialtySubtypes()->syncWithoutDetaching($subtypeIds);
        $trade = SpecialtySubtype::query()->with('specialty')->find($subtypeIds[0])?->specialty?->name;
        if ($trade === null) {
            return;
        }

        $company->forceFill(['primary_specialty' => $trade])->save();
        $standing = $user->progress;
        if ($standing instanceof UserProgress && Typed::filled($standing->selected_profession) === null) {
            $standing->forceFill(['selected_profession' => $trade])->save();
        }
    }

    /**
     * @param  array<array-key, mixed>  $vehicles
     * @param  array<array-key, mixed>  $tools
     */
    private function keepEquipment(User $user, array $vehicles, array $tools): void
    {
        foreach ($vehicles as $vehicle) {
            EquipmentInventory::query()->create([
                'user_id' => $user->id,
                'type' => 'vehicle',
                'vehicle_type' => data_get($vehicle, 'type'),
                'vehicle_year' => data_get($vehicle, 'year'),
                'vehicle_make' => data_get($vehicle, 'make'),
                'vehicle_model' => data_get($vehicle, 'model'),
            ]);
        }

        foreach ($tools as $tool) {
            EquipmentInventory::query()->create(['user_id' => $user->id, 'type' => 'tool', 'tool_name' => $tool]);
        }
    }

    private function award(User $user): void
    {
        $standing = $user->progress;
        if ($standing instanceof UserProgress) {
            UserXpEntry::query()->create([
                'user_id' => $user->id,
                'xp_change' => self::FOUNDING_XP,
                'source' => 'onboarding_complete',
                'description' => 'Completed founding onboarding with Homie',
            ]);
            $standing->addXp(self::FOUNDING_XP);
        }

        UserQuest::query()->where('user_id', $user->id)
            ->whereHas('questDefinition', static fn (QueryBuilder $quest): QueryBuilder => $quest->where('code', 'complete_onboarding'))
            ->first()
            ?->update(['status' => 'completed', 'progress' => 100, 'completed_at' => Date::now()]);
    }
}
