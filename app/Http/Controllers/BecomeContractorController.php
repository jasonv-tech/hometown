<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Contractors\ProvisionContractorAction;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class BecomeContractorController extends Controller
{
    /**
     * Show the "Become a Contractor" page
     */
    public function show(Request $request): RedirectResponse|View
    {
        $user = $this->actor($request);

        if (! $user->canBecomeContractor()) {
            return to_route('portal.contractor')
                ->with('info', 'You are already a contractor.');
        }

        return view('web.portal.become-contractor', [
            'profileContext' => $user->getProfileContext(),
        ]);
    }

    /** The portal's "Become a contractor": opens the business and sends the page on to onboarding. */
    public function start(Request $request): JsonResponse
    {
        $user = $this->actor($request);

        if (! $user->canBecomeContractor()) {
            return response()->json([
                'error' => 'You are already a contractor or cannot become one.',
            ], 400);
        }

        // Phase 9: business_name required when converting client → contractor.
        // Stops the legacy "<First>'s Company" placeholder from being created
        // when a client clicks "Become a contractor".
        $validated = ValidInput::of($request->all(), [
            'business_name' => ['required', 'string', 'min:2', 'max:120'],
        ], [
            'business_name.required' => 'Enter your business name to start.',
            'business_name.min' => 'The business name needs at least 2 characters.',
        ]);

        try {
            resolve(ProvisionContractorAction::class)->execute($user, Typed::stringOrNull($validated['business_name'] ?? null), 'conversion');
        } catch (Throwable $throwable) {
            Log::error('Could not start a contractor conversion', ['user_id' => $user->id, 'error' => $throwable->getMessage()]);

            return response()->json(['error' => 'We couldn’t start your setup. Try again in a minute.'], 500);
        }

        return response()->json([
            'success' => true,
            'redirect' => route('portal.contractor.onboarding'),
        ]);
    }
}
