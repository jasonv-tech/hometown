<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\Contractors\ProvisionContractorAction;
use App\Http\Controllers\Controller;
use App\Services\ProfileCompletenessService;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProfileController extends Controller
{
    /**
     * What's missing from the profile and what it costs the contractor, so the app can nudge them to fill it (the data
     * the phone line + customer search depend on). Powered by ProfileCompletenessService, single source of truth.
     */
    public function completeness(Request $request): JsonResponse
    {
        $project = resolve(ProfileCompletenessService::class)
            ->projectFor($this->actor($request));

        return response()->json(['data' => $project]);
    }

    /** The app's "Become a contractor": opens the business and answers with the account as it is now. */
    public function becomeContractor(Request $request): JsonResponse
    {
        $user = $this->actor($request);

        if (! $user->canBecomeContractor()) {
            return response()->json([
                'success' => false,
                'error' => 'You are already a contractor or cannot become one.',
            ], 400);
        }

        // Phase 9: business_name required to convert client → contractor. Accepts either `business_name` or legacy
        // `company_name` field name for back-compat with mobile clients that haven't shipped the updated form yet.
        $validated = ValidInput::of($request->all(), [
            'business_name' => ['required_without:company_name', 'string', 'min:2', 'max:120'],
            'company_name' => ['required_without:business_name', 'string', 'min:2', 'max:120'],
        ], [
            'business_name.required_without' => 'Business name is required for contractors.',
            'company_name.required_without' => 'Business name is required for contractors.',
        ]);

        try {
            resolve(ProvisionContractorAction::class)->execute($user, Typed::stringOrNull($validated['business_name'] ?? ($validated['company_name'] ?? null)), 'conversion');
        } catch (Throwable $throwable) {
            Log::error('Could not start a contractor conversion', ['user_id' => $user->id, 'error' => $throwable->getMessage()]);

            return response()->json(['success' => false, 'error' => 'We couldn’t start your setup. Try again in a minute.'], 500);
        }

        // Reload user with company
        $user->load('company');

        return response()->json([
            'success' => true,
            'user' => $user,
            'profile' => $user->getProfileContext(),
            'needsOnboarding' => true,
        ]);
    }
}
