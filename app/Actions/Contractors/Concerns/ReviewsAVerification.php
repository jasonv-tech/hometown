<?php

declare(strict_types=1);

namespace App\Actions\Contractors\Concerns;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Throwable;

/** What every admin decision on a contractor's verification checks first, and what it clears after. */
trait ReviewsAVerification
{
    private function guardReview(User $admin, User $contractor): void
    {
        if (! $admin->isAdmin()) {
            abort(403, 'Only admins can review verifications.');
        }

        if (($contractor->is_contractor !== true)) {
            abort(422, 'User is not a contractor.');
        }
    }

    private function flushMatchingCache(): void
    {
        try {
            // Forget every cache key version ever shipped, admins approving a pro must see them in matching
            // immediately, regardless of which ProviderSearchService version is live. New versions append here.
            Cache::forget('companies_verified_v5');
            Cache::forget('companies_verified_v3');
        } catch (Throwable) {
            // best-effort; the TTL will catch up.
        }
    }
}
