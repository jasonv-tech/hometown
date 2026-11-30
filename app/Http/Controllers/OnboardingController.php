<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Onboarding\SaveOnboardingScreenAction;
use App\Models\OnboardingProgress;
use App\Models\User;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The pro's founding onboarding with Homie, screen by screen. */
class OnboardingController extends Controller
{
    public function progress(Request $request): JsonResponse
    {
        $user = $this->actor($request);
        $progress = OnboardingProgress::query()->firstOrCreate(['user_id' => $user->id, 'profile_type' => 'contractor'], [
            'current_screen' => 0,
            'founding_progress' => 0,
            'is_completed' => false,
            'onboarding_type' => $user->is_dual_profile === true ? 'conversion' : 'initial',
        ]);

        return response()->json($this->payload($progress, $user));
    }

    public function update(Request $request, SaveOnboardingScreenAction $save): JsonResponse
    {
        $user = $this->actor($request);
        $progress = OnboardingProgress::query()->where('user_id', $user->id)->where('profile_type', 'contractor')->firstOrFail();

        try {
            $save->execute($user, $progress, $request->integer('current_screen'), $request->all(), $request->boolean('complete_onboarding'));
        } catch (Exception $exception) {
            return response()->json(['error' => $exception->getMessage()], 500);
        }

        return response()->json($this->payload($progress, $user));
    }

    /** @return array<string, mixed> */
    private function payload(OnboardingProgress $progress, User $user): array
    {
        $user->refresh();
        $company = $user->companies()->first();

        return [
            'progress' => $progress->fresh(),
            'user' => ['id' => $user->id, 'first_name' => $user->first_name, 'last_name' => $user->last_name, 'phone' => $user->phone, 'email' => $user->email, 'contractor_status' => $user->contractor_status],
            'company' => $company !== null ? [
                'id' => $company->id,
                'service_area' => $company->service_area,
                'service_radius_km' => $company->service_radius_km,
                'primary_specialty' => $company->primary_specialty,
                'zipcode' => $company->zipcode,
                'latitude' => $company->latitude,
                'longitude' => $company->longitude,
            ] : null,
        ];
    }
}
