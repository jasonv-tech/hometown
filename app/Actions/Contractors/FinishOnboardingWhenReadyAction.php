<?php

declare(strict_types=1);

namespace App\Actions\Contractors;

use App\Models\Company;
use App\Models\OnboardingProgress;
use App\Models\User;

/**
 * Whether a pro is past onboarding: done before, or done now because their business already has a service area, a rate
 * and a trade, so nobody walks through the screens for answers the account already has.
 */
final readonly class FinishOnboardingWhenReadyAction
{
    public function execute(User $user): bool
    {
        $progress = $user->is_dual_profile ? $user->contractorOnboardingProgress : $user->onboardingProgress;
        if ($progress instanceof OnboardingProgress && $progress->is_completed) {
            return true;
        }

        $company = $user->company ?? $user->companies()->first();
        if ($user->is_contractor !== true || ! $company instanceof Company || in_array($company->service_area, [null, ''], true) || in_array($company->hourly_rate, [null, 0, 0.0, '0', '0.00'], true) || ! $company->specialtySubtypes()->exists()) {
            return false;
        }

        $progress ??= OnboardingProgress::query()->firstOrCreate(
            ['user_id' => $user->id, 'profile_type' => 'contractor'],
            ['current_screen' => 0, 'founding_progress' => 0, 'is_completed' => false, 'onboarding_type' => $user->is_dual_profile ? 'conversion' : 'initial'],
        );
        $progress->forceFill(['is_completed' => true, 'completed_at' => now(), 'current_screen' => max($progress->current_screen ?? 0, 13), 'founding_progress' => 100])->save();

        return true;
    }
}
