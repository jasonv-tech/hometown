<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Contracts\Billing\BillingGatewayContract;
use App\Models\Platform\BillingCustomer;

/** Name, address, tax status and tax id in Stripe; the tax id is added once and kept on the row. */
final readonly class SyncStripeTaxProfileAction
{
    public function __construct(private BillingGatewayContract $gateway, private EnsureStripeCustomerAction $stripeCustomer) {}

    public function execute(BillingCustomer $customer): void
    {
        $stripeId = $this->stripeCustomer->execute($customer);
        $this->gateway->syncTaxProfile($stripeId, $customer->account());
        $taxId = trim((string) $customer->tax_id);
        if ($taxId !== '' && $customer->stripe_tax_id === null) {
            $customer->forceFill(['stripe_tax_id' => $this->gateway->addTaxId($stripeId, (string) $customer->country, $taxId)])->save();
        }
    }
}
