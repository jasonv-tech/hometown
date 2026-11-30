<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\App;

use App\Http\Controllers\Controller;
use App\Models\Store\AppVersionPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** GET /api/app/version-policy: the oldest and newest app versions of the caller's platform. */
final class VersionPolicyController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $platform = strtolower((string) $request->header('X-App-Platform', 'android')) === 'ios' ? 'ios' : 'android';
        $policy = AppVersionPolicy::query()->where('platform', $platform)->first();
        if (! $policy instanceof AppVersionPolicy) {
            return response()->json(['message' => 'No version policy for this platform.', 'error' => 'not_found'], 404);
        }

        $locale = str_starts_with((string) $request->getPreferredLanguage(['en', 'es']), 'es') ? 'es' : 'en';

        return response()->json(['data' => [
            'platform' => $policy->platform, 'min_supported' => $policy->min_supported, 'latest' => $policy->latest,
            'grace_until' => $policy->grace_until?->toIso8601String(), 'message' => $policy->messageIn($locale), 'store_url' => $policy->store_url,
        ]]);
    }
}
