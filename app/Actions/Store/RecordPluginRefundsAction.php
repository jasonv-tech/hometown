<?php

declare(strict_types=1);

namespace App\Actions\Store;

use App\Actions\Money\RecordPluginRevenueAction;
use App\Contracts\Billing\BillingGatewayContract;
use App\Models\Money\PluginRevenueEvent;
use App\Models\Store\Plugin;
use App\Support\StripeValue;

/**
 * A refunded charge of a pro's plugin invoice takes the refund off the developer's month. Stripe reports the running
 * total refunded on the charge, so each plugin line gets its share of that total and only the part not yet taken off
 * is recorded; a retried or repeated event records nothing new.
 */
final readonly class RecordPluginRefundsAction
{
    public function __construct(private BillingGatewayContract $gateway, private RecordPluginRevenueAction $revenue) {}

    /**
     * How many plugin lines it took a refund from.
     *
     * @param  array<mixed>  $charge
     */
    public function execute(array $charge): int
    {
        $paymentIntent = StripeValue::text($charge['payment_intent'] ?? null);
        $amount = StripeValue::int($charge['amount'] ?? 0);
        $refunded = min($amount, StripeValue::int($charge['amount_refunded'] ?? 0));
        $invoice = $paymentIntent === '' || $amount <= 0 || $refunded <= 0 ? null : $this->gateway->invoiceOfPayment($paymentIntent);
        if ($invoice === null) {
            return 0;
        }

        $taken = 0;
        foreach (PluginRevenueEvent::query()->where('source', 'stripe')->where('kind', 'charge')->where('source_ref', 'like', StripeValue::text($invoice['id'] ?? null).':%')->get() as $sale) {
            $share = intdiv($sale->gross_cents * $refunded, $amount);
            $already = (int) PluginRevenueEvent::query()->where('source', 'stripe')->where('kind', 'refund')->where('source_ref', 'like', $sale->source_ref.':%')->sum('gross_cents');
            $plugin = Plugin::query()->find($sale->plugin_id);
            if ($share > $already && $plugin instanceof Plugin) {
                $this->revenue->execute($plugin, 'stripe', $sale->source_ref.':'.$refunded, 'refund', $share - $already, 0, StripeValue::text($invoice['currency'] ?? 'usd'), now());
                $taken++;
            }
        }

        return $taken;
    }
}
