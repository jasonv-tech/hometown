<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Contracts\Billing\BillingGatewayContract;
use App\Models\Money\ReferralSettlement;
use App\Models\Platform\BillingCustomer;
use App\Support\StripeValue;

/** The card a Checkout session saved, kept on file for the automatic top-up. */
final readonly class KeepCheckoutCardAction
{
    public function __construct(private BillingGatewayContract $gateway) {}

    /**
     * A Checkout session that saved a card (mode setup) or paid with one kept for later.
     *
     * @param  array<mixed>  $session
     */
    public function execute(array $session): void
    {
        // A referral commission paid by card: the settlement is paid, and the card is the payer's, not an account's.
        // Only money that arrived counts, and only on a commission still open: a voided one stays voided.
        $settlement = data_get($session, 'metadata.referral_settlement_id');
        if (is_string($settlement) && $settlement !== '') {
            $paid = StripeValue::text($session['payment_status'] ?? null) === 'paid'
                ? ReferralSettlement::query()->whereKey((int) $settlement)->whereIn('status', ['due', 'pending'])->first()
                : null;
            $paid?->forceFill(['status' => 'paid', 'settled_at' => now()])->save();
            $paid?->referral?->forceFill(['settlement_status' => 'paid'])->save();

            return;
        }

        $customer = BillingCustomer::byStripeId(StripeValue::text($session['customer'] ?? null));
        if (! $customer instanceof BillingCustomer) {
            return;
        }

        $id = StripeValue::text($session['id'] ?? null);
        $stripeId = StripeValue::text($session['customer'] ?? null);
        if ($id !== '' && $this->gateway->keepCardFrom($stripeId, $id)) {
            // A new card also resumes an automatic top-up the old card's decline paused.
            $customer->forceFill(['card_on_file' => true, 'auto_topup_paused_at' => null])->save();
        }
    }
}
