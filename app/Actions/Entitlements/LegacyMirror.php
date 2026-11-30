<?php

declare(strict_types=1);

namespace App\Actions\Entitlements;

use App\Models\Entitlement;
use App\Models\User;

/**
 * The columns 1.4.x apps read from /api/subscription, written from the rows: paid tiers from the store and
 * Stripe rows, and the store's entitlement ids. B18 drops them once those versions are retired.
 */
final readonly class LegacyMirror
{
    public function sync(User $user): void
    {
        $paid = Entitlement::query()->heldBy($user)->current()->whereIn('source', ['iap', 'stripe'])->get(['feature', 'source', 'metadata']);
        $features = $paid->pluck('feature')->all();
        $tier2 = in_array('bundle.workforce', $features, true);
        $ids = $paid->where('source', 'iap')->map(static fn (Entitlement $row): mixed => $row->metadata['entitlement_id'] ?? null)->filter(static fn (mixed $id): bool => is_string($id))->values()->all();

        $user->forceFill([
            'app_tier1_active' => $tier2 || in_array('bundle.productivity', $features, true),
            'app_tier2_active' => $tier2,
            'app_entitlements' => $ids,
            'app_entitlements_synced_at' => now(),
        ])->saveQuietly();
    }
}
