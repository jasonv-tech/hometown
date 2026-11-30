<?php

declare(strict_types=1);

namespace App\Actions\Store;

use App\Actions\Billing\EnsureStripeCustomerAction;
use App\Contracts\Billing\BillingGatewayContract;
use App\Contracts\Entitlements\EntitlementResolverContract;
use App\Domain\Store\PluginAccess;
use App\Enums\Store\PluginPricingModel;
use App\Models\Platform\BillingCustomer;
use App\Models\Store\Plugin;
use App\Models\User;

/**
 * A Stripe Checkout page for a pro's plugin: the monthly subscription of a monthly plugin, the purchase of a one-time
 * one, or the AI subscription of a one-time plugin the pro already owns. The right comes from Stripe's webhook, never
 * from the page.
 */
final readonly class StartPluginCheckoutAction
{
    public const string PLUGIN = 'plugin';

    public const string AI = 'ai';

    public function __construct(
        private BillingGatewayContract $gateway,
        private EnsureStripeCustomerAction $stripeCustomer,
        private EntitlementResolverContract $rights,
        private PluginAccess $access,
    ) {}

    /** The page's URL, or null when there is nothing to sell: no Stripe price, already owned or in the plan, or the AI of a plugin not owned. */
    public function execute(User $user, Plugin $plugin, string $what = self::PLUGIN): ?string
    {
        $price = $this->priceFor($user, $plugin, $what);
        if ($price === null) {
            return null;
        }

        $back = url('/portal/contractor/store/'.$plugin->slug);
        $customer = $this->stripeCustomer->execute(BillingCustomer::forUser($user));
        $page = $plugin->pricing_model === PluginPricingModel::OneTime && $what === self::PLUGIN
            ? $this->gateway->pluginPurchase($customer, $price, $user->id, $plugin->feature(), $back.'?checkout=done', $back.'?checkout=cancelled')
            : $this->gateway->pluginCheckout($customer, $price, $user->id, $back.'?checkout=done', $back.'?checkout=cancelled');

        return $page['url'];
    }

    private function priceFor(User $user, Plugin $plugin, string $what): ?string
    {
        // A pro whose plan already gives everything it does is not sold it, nor its AI.
        if ($this->access->planGives($user, $plugin)) {
            return null;
        }

        $price = match (true) {
            $what === self::AI => $plugin->sellsAi() && $this->rights->has($user, $plugin->feature()) ? $plugin->stripe_ai_price_id : null,
            $plugin->pricing_model === PluginPricingModel::Monthly => $plugin->stripe_price_id,
            // Bought once is owned: no second page for the same plugin.
            $plugin->pricing_model === PluginPricingModel::OneTime => $this->rights->has($user, $plugin->feature()) ? null : $plugin->stripe_one_time_price_id,
            default => null,
        };

        return is_string($price) && $price !== '' ? $price : null;
    }
}
