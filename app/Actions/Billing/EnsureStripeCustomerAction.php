<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Contracts\Billing\BillingGatewayContract;
use App\Models\Platform\BillingCustomer;
use Illuminate\Support\Facades\DB;

/** The Stripe customer behind a billing customer, made once under its lock and kept on its row. */
final readonly class EnsureStripeCustomerAction
{
    public function __construct(private BillingGatewayContract $gateway) {}

    /** The Stripe customer id. */
    public function execute(BillingCustomer $customer): string
    {
        if (is_string($customer->stripe_customer_id) && $customer->stripe_customer_id !== '') {
            return $customer->stripe_customer_id;
        }

        return DB::transaction(function () use ($customer): string {
            $locked = BillingCustomer::query()->lockForUpdate()->findOrFail($customer->id);
            if (is_string($locked->stripe_customer_id) && $locked->stripe_customer_id !== '') {
                return $locked->stripe_customer_id;
            }

            $id = $this->gateway->createCustomer($locked->account());
            $locked->forceFill(['stripe_customer_id' => $id])->save();
            $customer->setRawAttributes($locked->getAttributes(), true);

            return $id;
        });
    }
}
