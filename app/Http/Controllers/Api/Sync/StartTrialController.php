<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Sync;

use App\Actions\Entitlements\StartTrialAction;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** POST /api/subscription/trial: the web paywall's seven free days of Workforce, once per account. */
final class StartTrialController extends Controller
{
    public function __invoke(Request $request, StartTrialAction $trial): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $trial->execute($user)
            ? response()->json(['status' => 'started', 'tier2' => $user->refresh()->hasTier2()])
            : response()->json(['message' => 'This account already had its free trial.', 'error' => 'trial_used'], 409);
    }
}
