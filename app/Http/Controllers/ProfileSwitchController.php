<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\OnboardingProgress;
use App\Models\Platform\ApiTenant;
use App\Models\User;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileSwitchController extends Controller
{
    /**
     * Switch between the client and contractor profiles, or to the developer portal for anyone who owns an Estimate
     * API account. The contractor side opens once its onboarding is complete.
     */
    public function switch(Request $request): JsonResponse
    {
        $user = $this->actor($request);
        if ($request->input('profile') === 'developer') {
            abort_unless(ApiTenant::query()->where('owner_user_id', $user->id)->exists(), 403);

            return $this->switched($user, 'developer', '/portal/developer');
        }

        if (! $user->mayUseBothProfiles()) {
            return response()->json(['error' => 'You do not have multiple profiles to switch between.'], 403);
        }

        $profile = Typed::string(ValidInput::of($request->all(), ['profile' => ['required', 'in:client,contractor']])['profile'] ?? null);
        if ($profile === 'contractor' && ! $this->contractorSideIsReady($user)) {
            return response()->json(['error' => 'You must complete the contractor onboarding first.', 'redirect' => route('portal.contractor.onboarding')], 400);
        }

        return $this->switched($user, $profile, $profile === 'contractor' ? route('portal.contractor') : route('portal.client'));
    }

    /** Onboarding finished on the contractor side, or the account did it before that side kept its own progress. */
    private function contractorSideIsReady(User $user): bool
    {
        if ($user->contractorOnboardingProgress?->is_completed === true) {
            return true;
        }

        if (! $user->hasCompletedContractorOnboarding()) {
            return false;
        }

        OnboardingProgress::query()->updateOrCreate(['user_id' => $user->id, 'profile_type' => 'contractor'], [
            'current_screen' => 13, 'founding_progress' => 100, 'is_completed' => true, 'completed_at' => now(),
            'onboarding_type' => $user->is_dual_profile === true ? 'conversion' : 'initial',
        ]);

        return true;
    }

    private function switched(User $user, string $profile, string $redirect): JsonResponse
    {
        $user->forceFill(['active_profile' => $profile])->save();

        return response()->json(['success' => true, 'active_profile' => $profile, 'redirect' => $redirect]);
    }
}
