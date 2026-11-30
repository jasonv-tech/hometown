<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Actions\Entitlements\EntitlementWriter;
use App\Actions\Store\DeactivatePluginAction;
use App\Actions\Store\InstallPurchasedPluginsAction;
use App\Contracts\Entitlements\EntitlementResolverContract;
use App\Enums\Entitlements\EntitlementSource;
use App\Models\Store\Plugin;
use App\Models\User;
use App\Support\StripeValue;
use App\Support\Typed;
use Illuminate\Support\Facades\Date;

/**
 * A pro's subscription to a plugin or to all the add-ons, bought on the web: each price names its feature in
 * metadata.feature, or is the Stripe price set on the plugin in the panel, and the subscription names the pro in
 * metadata.user_id. A live subscription keeps the right
 * three days past its period; any other state ends the Stripe rows and turns off a plugin nothing else pays for.
 */
final readonly class SyncPluginSubscriptionAction
{
    private const array LIVE = ['active', 'trialing', 'past_due'];

    private const int GRACE_DAYS = 3;

    public function __construct(
        private EntitlementWriter $rights,
        private InstallPurchasedPluginsAction $install,
        private EntitlementResolverContract $resolver,
        private DeactivatePluginAction $deactivate,
    ) {}

    /**
     * True when the subscription sells a plugin or a bundle, whether or not it changed a right.
     *
     * @param  array<mixed>  $subscription  a subscription as Stripe has it now
     */
    public function execute(array $subscription): bool
    {
        $features = $this->features($subscription);
        if ($features === []) {
            return false;
        }

        $metadata = is_array($subscription['metadata'] ?? null) ? $subscription['metadata'] : [];
        $user = User::query()->find(StripeValue::int($metadata['user_id'] ?? 0));
        $ref = 'sub:'.StripeValue::text($subscription['id'] ?? null);
        if (! $user instanceof User || $ref === 'sub:') {
            return true;
        }

        if (! in_array(StripeValue::text($subscription['status'] ?? null), self::LIVE, true)) {
            $this->rights->revoke($user, EntitlementSource::Stripe, $ref);
            // A plugin nothing else pays for is turned off, so the store offers to subscribe again.
            foreach (Plugin::query()->whereIn('revenuecat_entitlement_id', $features)->get() as $plugin) {
                if (! $this->resolver->has($user, Typed::string($plugin->revenuecat_entitlement_id))) {
                    $this->deactivate->execute($user, $plugin);
                }
            }

            return true;
        }

        $end = StripeValue::int($this->firstItem($subscription)['current_period_end'] ?? $subscription['current_period_end'] ?? 0);
        $endsAt = $end > 0 ? Date::createFromTimestamp($end)->addDays(self::GRACE_DAYS) : null;
        foreach ($features as $feature) {
            $this->rights->grant($user, $feature, EntitlementSource::Stripe, $ref, $endsAt);
        }

        $this->install->execute($user, $features, 'stripe');

        return true;
    }

    /**
     * @param  array<mixed>  $subscription
     * @return list<string> the plugin and bundle features its prices sell
     */
    private function features(array $subscription): array
    {
        $items = is_array($subscription['items'] ?? null) && is_array($subscription['items']['data'] ?? null) ? $subscription['items']['data'] : [];
        $features = [];
        foreach ($items as $item) {
            // The price's own metadata, or the plugin whose Stripe price the team set in the panel.
            $feature = StripeValue::text(data_get($item, 'price.metadata.feature'));
            $price = StripeValue::text(data_get($item, 'price.id'));
            if ($feature === '' && $price !== '') {
                $plugin = Plugin::query()->where('stripe_price_id', $price)->first();
                // The AI subscription of a one-time plugin grants its AI, not the plugin, which the pro already owns.
                $ai = $plugin instanceof Plugin ? null : Plugin::query()->where('stripe_ai_price_id', $price)->first();
                $feature = match (true) {
                    $plugin instanceof Plugin => $plugin->revenuecat_entitlement_id ?? $plugin->feature(),
                    $ai instanceof Plugin => $ai->aiFeature(),
                    default => '',
                };
            }
            if (str_starts_with($feature, 'plugin.') || str_starts_with($feature, 'bundle.')) {
                $features[] = $feature;
            }
        }

        return array_values(array_unique($features));
    }

    /**
     * @param  array<mixed>  $subscription
     * @return array<mixed>
     */
    private function firstItem(array $subscription): array
    {
        $first = data_get($subscription, 'items.data.0');

        return is_array($first) ? $first : [];
    }
}
