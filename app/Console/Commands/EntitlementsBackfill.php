<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Entitlements\EntitlementWriter;
use App\Enums\Entitlements\EntitlementSource;
use App\Models\Entitlement;
use App\Models\PromoCodeRedemption;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Console\Command;
use Illuminate\Contracts\Database\Query\Builder;

/**
 * Turns the access users hold today into entitlement rows, once and safely again: store subscriptions from the
 * mirrored RevenueCat ids, promo redemptions still running, and the rest of a granted date (the Plan card,
 * workforce:grant-free and referral days, which left no history) as the team's own grant.
 */
final class EntitlementsBackfill extends Command
{
    protected $signature = 'entitlements:backfill {--dry : Count the rows without writing them}';

    protected $description = 'Write entitlement rows for the access users already have';

    public function handle(EntitlementWriter $rights): int
    {
        $dry = (bool) $this->option('dry');
        $counts = array_fill_keys(['iap', 'promo', 'admin'], 0);

        User::query()->where(static fn (Builder $q): Builder => $q->where('app_tier1_active', true)->orWhere('app_tier2_active', true)
            ->orWhere('app_tier1_free_until', '>', now())->orWhere('app_tier2_free_until', '>', now()))
            ->eachById(function (User $user) use ($rights, $dry, &$counts): void {
                foreach ($this->rowsFor($user) as [$feature, $source, $ref, $endsAt, $metadata]) {
                    // A row already written, revoked by the team or renewed since, is never touched again.
                    if (Entitlement::query()->where('source', $source)->where('source_ref', $ref)->where('feature', $feature)->exists()) {
                        continue;
                    }

                    $counts[$source->value] = ($counts[$source->value] ?? 0) + 1;
                    if (! $dry) {
                        $rights->grant($user, $feature, $source, $ref, $endsAt, metadata: $metadata);
                    }
                }
            });

        $this->table(['source', 'rows'], array_map(static fn (string $source, int $rows): array => [$source, (string) $rows], array_keys($counts), $counts));
        $this->info($dry ? 'Nothing was written (--dry).' : 'Rows written.');

        return self::SUCCESS;
    }

    /**
     * The store's rights, the promo codes still running, and an admin grant that outlasts them.
     *
     * @return list<array{0: string, 1: EntitlementSource, 2: string, 3: CarbonInterface|null, 4: array<string, mixed>|null}>
     */
    private function rowsFor(User $user): array
    {
        $rows = array_map(static fn (string $id): array => [
            match ($id) {
                'workforce', 'tier2' => 'bundle.workforce',
                'productivity', 'tier1' => 'bundle.productivity',
                default => $id,
            },
            EntitlementSource::Iap, 'rc:'.$user->id.':'.$id, null, ['entitlement_id' => $id, 'backfilled' => true],
        ], $this->storeIds($user));

        $promoUntil = null;
        foreach (PromoCodeRedemption::query()->where('user_id', $user->id)->where('granted_until', '>', now())->get() as $redemption) {
            $rows[] = ['bundle.workforce', EntitlementSource::Promo, 'promo:'.$redemption->id, $redemption->granted_until, null];
            $promoUntil = $promoUntil === null || $redemption->granted_until?->gt($promoUntil) === true ? $redemption->granted_until : $promoUntil;
        }

        return [...$rows, ...self::adminRows($user, $promoUntil)];
    }

    /**
     * A free period set by hand that runs past every promo code.
     *
     * @return list<array{0: string, 1: EntitlementSource, 2: string, 3: CarbonInterface|null, 4: array<string, mixed>|null}>
     */
    private static function adminRows(User $user, ?CarbonInterface $promoUntil): array
    {
        $rows = [];
        foreach (['bundle.workforce' => $user->app_tier2_free_until, 'bundle.productivity' => $user->app_tier1_free_until] as $feature => $until) {
            if ($until !== null && $until->isFuture() && ($promoUntil === null || $until->gt($promoUntil))) {
                $rows[] = [$feature, EntitlementSource::Admin, 'admin:legacy:'.$user->id, $until, ['backfilled' => true]];
            }
        }

        return $rows;
    }

    /** @return list<string> the store entitlements the user pays for, from the mirror, or from the tier flags alone */
    private function storeIds(User $user): array
    {
        $ids = array_values(array_filter((array) $user->app_entitlements, is_string(...)));
        if ($ids !== []) {
            return $ids;
        }

        return $user->app_tier2_active ? ['workforce'] : ($user->app_tier1_active ? ['productivity'] : []);
    }
}
