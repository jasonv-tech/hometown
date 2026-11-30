<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Contracts\Entitlements\EntitlementResolverContract;
use App\Enums\Entitlements\EntitlementSource;
use App\Models\Entitlement;
use App\Support\Offer;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Date;

/** What the account has paid for or been given: the plan tiers the entitlement resolver grants, and free access until the offer ends. */
trait HoldsAPlan
{
    /** Tier 1 (Pro) is open: the productivity or workforce bundle, from any source, the giveaway included. */
    public function hasTier1(): bool
    {
        $rights = resolve(EntitlementResolverContract::class);

        return $rights->has($this, 'bundle.productivity') || $rights->has($this, 'bundle.workforce');
    }

    /** Tier 2 (Workforce) is open, from any source, the giveaway included. */
    public function hasTier2(): bool
    {
        return resolve(EntitlementResolverContract::class)->has($this, 'bundle.workforce');
    }

    /** One feature is open for this account: its plan brings it, or the team switched it on, and not off. */
    public function may(string $feature): bool
    {
        return resolve(EntitlementResolverContract::class)->has($this, $feature);
    }

    /**
     * Paying through a store or Stripe, as opposed to holding access that was given: someone who never bought
     * anything must not be sent to the store to cancel a subscription that does not exist.
     */
    public function isSubscriber(): bool
    {
        return Entitlement::query()->heldBy($this)->current()->whereIn('source', [EntitlementSource::Iap, EntitlementSource::Stripe])->exists();
    }

    /** When the free access runs out, whichever lasts longer: the giveaway or a right given to this account. */
    public function freeAccessUntil(): ?CarbonInterface
    {
        $given = Entitlement::query()->heldBy($this)->current()->whereNotIn('source', [EntitlementSource::Iap, EntitlementSource::Stripe])
            ->whereNotNull('ends_at')->max('ends_at');
        $dates = array_filter([Offer::freeUntil(), is_string($given) ? Date::parse($given) : null], static fn (?CarbonInterface $d): bool => $d instanceof CarbonInterface && $d->isFuture());

        return $dates === [] ? null : max($dates);
    }
}
