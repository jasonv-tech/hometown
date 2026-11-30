<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Sync;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Server-side mirror of the user's RevenueCat entitlements. The app checks this
 * at start in addition to the RevenueCat SDK (belt + suspenders) so gating
 * survives a tampered client.
 */
class SubscriptionController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $this->actor($request);

        return response()->json([
            'data' => [
                // hasTier1/hasTier2 fold in any active promo grant (free month)
                // on top of the real RevenueCat-mirrored flags.
                'tier1_active' => $user->hasTier1(),
                'tier2_active' => $user->hasTier2(),
                // Access can come from a purchase, a promo grant, or the launch giveaway. The app has to tell them
                // apart: it must not offer "manage your subscription" to someone who never bought one, and it should be
                // able to say when free access runs out.
                'is_subscriber' => $user->isSubscriber(),
                'free_until' => $user->freeAccessUntil()?->toIso8601String(),
                'entitlements' => $user->app_entitlements ?? [],
                'synced_at' => $user->app_entitlements_synced_at?->toIso8601String(),
            ],
        ]);
    }
}
