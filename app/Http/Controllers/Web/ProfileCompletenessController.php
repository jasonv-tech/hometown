<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\ProfileCompletenessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Lightweight endpoint that returns the ProfileCompletenessService
 * projection for the current user. Powers the dashboard stepper +
 * any future "complete your profile" prompts.
 */
final class ProfileCompletenessController extends Controller
{
    public function __construct(private readonly ProfileCompletenessService $service) {}

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        if (($user === null)) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        // Dashboards pass ?perspective=client|contractor so dual-profile
        // users see the right candidate list for the page they're on.
        $perspective = $request->query('perspective');
        $perspective = in_array($perspective, ['client', 'contractor'], true) ? $perspective : null;

        return response()->json($this->service->projectFor($user, $perspective));
    }
}
