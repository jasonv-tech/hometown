<?php

declare(strict_types=1);

namespace App\Actions\Credits;

use App\Contracts\Billing\BillingGatewayContract;
use App\Models\Platform\BillingCustomer;
use App\Models\Platform\CreditLot;

/**
 * A live lot's credits as a Stripe Credit Grant, so the metered price never bills credits the customer
 * already has. One grant per lot: the lot id is the idempotency key, and a retry gets the same grant.
 */
final readonly class MirrorCreditGrantAction
{
    public function __construct(private BillingGatewayContract $gateway) {}

    public function execute(CreditLot $lot): void
    {
        $customer = BillingCustomer::query()->find($lot->billing_customer_id);
        $stripeId = $customer?->stripe_customer_id;
        $name = $lot->stripeName();
        if ($customer === null || ! is_string($stripeId) || $stripeId === '' || $name === null || ! $lot->belongsInStripe()) {
            return;
        }

        $grant = $this->gateway->grantCredits(
            $stripeId,
            $lot->credits_total,
            strtolower($customer->currency),
            $lot->kind === 'paid' ? 'paid' : 'promotional',
            $lot->expires_at,
            $name,
            'credit-lot-'.$lot->id,
        );
        $lot->forceFill(['stripe_credit_grant_id' => $grant])->save();
    }
}
