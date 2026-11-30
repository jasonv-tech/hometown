<?php

declare(strict_types=1);

namespace App\Actions\Store;

use App\Actions\Entitlements\EntitlementWriter;
use App\Enums\Entitlements\EntitlementSource;
use App\Models\User;
use App\Support\StripeValue;

/**
 * A paid Checkout of a one-time plugin: the pro owns it for good, under the payment's reference so a full refund can
 * take it back, and it turns on. The session names the pro and the feature it sells in its metadata.
 */
final readonly class GrantPluginPurchaseAction
{
    public function __construct(private EntitlementWriter $rights, private InstallPurchasedPluginsAction $install) {}

    /**
     * True when the session sold a plugin, whether or not it changed a right.
     *
     * @param  array<mixed>  $session  a Checkout session as Stripe has it now
     */
    public function execute(array $session): bool
    {
        $feature = StripeValue::text(data_get($session, 'metadata.feature'));
        if (StripeValue::text($session['mode'] ?? null) !== 'payment' || ! str_starts_with($feature, 'plugin.')) {
            return false;
        }

        $user = User::query()->find(StripeValue::int(data_get($session, 'metadata.user_id', 0)));
        $payment = StripeValue::text($session['payment_intent'] ?? null);
        // An unpaid session (a bank debit still clearing) grants nothing yet; checkout.session.async_payment_succeeded
        // brings it back once it is paid.
        if (! $user instanceof User || $payment === '' || StripeValue::text($session['payment_status'] ?? null) !== 'paid') {
            return true;
        }

        $this->rights->grant($user, $feature, EntitlementSource::Stripe, self::ref($payment), null);
        $this->install->execute($user, [$feature], 'stripe');

        return true;
    }

    /** The reference a purchase's right is kept under: its payment. */
    public static function ref(string $paymentIntent): string
    {
        return 'pay:'.$paymentIntent;
    }
}
