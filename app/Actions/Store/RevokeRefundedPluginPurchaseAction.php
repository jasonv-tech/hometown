<?php

declare(strict_types=1);

namespace App\Actions\Store;

use App\Actions\Entitlements\EntitlementWriter;
use App\Contracts\Entitlements\EntitlementResolverContract;
use App\Enums\Entitlements\EntitlementSource;
use App\Models\Entitlement;
use App\Models\Store\Plugin;
use App\Models\User;
use App\Support\StripeValue;
use Illuminate\Support\Str;

/**
 * A one-time plugin refunded in full is no longer the pro's: its right ends and, unless something else still gives
 * it, the plugin turns off. A partial refund keeps the plugin; the developer's share is taken off either way by
 * RecordPluginRefundsAction.
 */
final readonly class RevokeRefundedPluginPurchaseAction
{
    public function __construct(
        private EntitlementWriter $rights,
        private EntitlementResolverContract $resolver,
        private DeactivatePluginAction $deactivate,
    ) {}

    /**
     * How many purchases it took back.
     *
     * @param  array<mixed>  $charge
     */
    public function execute(array $charge): int
    {
        $payment = StripeValue::text($charge['payment_intent'] ?? null);
        $amount = StripeValue::int($charge['amount'] ?? 0);
        if ($payment === '' || $amount <= 0 || StripeValue::int($charge['amount_refunded'] ?? 0) < $amount) {
            return 0;
        }

        $taken = 0;
        $ref = GrantPluginPurchaseAction::ref($payment);
        foreach (Entitlement::query()->where('source', EntitlementSource::Stripe)->where('source_ref', $ref)->whereNull('revoked_at')->get() as $row) {
            $user = $row->subject_type === (new User)->getMorphClass() ? User::query()->find($row->subject_id) : null;
            if (! $user instanceof User) {
                continue;
            }

            $this->rights->revoke($user, EntitlementSource::Stripe, $ref);
            // A purchase is always a plugin's: plugin.<slug>.
            $plugin = Plugin::query()->where('slug', Str::after($row->feature, 'plugin.'))->first();
            if ($plugin instanceof Plugin && ! $this->resolver->has($user, $plugin->feature())) {
                $this->deactivate->execute($user, $plugin);
            }

            $taken++;
        }

        return $taken;
    }
}
