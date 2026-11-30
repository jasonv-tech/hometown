<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Actions\Credits\GrantInvoiceCreditsAction;
use App\Actions\Store\GrantPluginPeriodCreditsAction;
use App\Actions\Store\GrantPluginPurchaseAction;
use App\Actions\Store\RecordPluginRefundsAction;
use App\Actions\Store\RevokeRefundedPluginPurchaseAction;
use App\Contracts\Billing\BillingGatewayContract;
use App\Models\StripeEvent;
use Illuminate\Support\Facades\Log;

/**
 * What each Billing event does. The event is read back from Stripe by its id, never trusted from the
 * webhook body, and a subscription is read as Stripe has it now, so events that arrive out of order
 * cannot bring back an old state. A type nobody acts on is only recorded and costs no call.
 */
final readonly class HandleStripeBillingEventAction
{
    private const array HANDLED = [
        'invoice.paid', 'invoice.payment_failed', 'checkout.session.completed', 'checkout.session.async_payment_succeeded', 'charge.refunded',
        'customer.subscription.created', 'customer.subscription.updated', 'customer.subscription.deleted',
    ];

    public function __construct(
        private BillingGatewayContract $gateway,
        private GrantInvoiceCreditsAction $grantCredits,
        private SyncApiSubscriptionAction $syncSubscription,
        private ClearPastDueAction $clearPastDue,
        private RecordFailedPaymentAction $recordFailedPayment,
        private KeepCheckoutCardAction $keepCard,
        private SyncPluginSubscriptionAction $syncPlugin,
        private GrantPluginPeriodCreditsAction $pluginCredits,
        private RecordPluginRefundsAction $pluginRefunds,
        private GrantPluginPurchaseAction $pluginPurchase,
        private RevokeRefundedPluginPurchaseAction $refundedPurchase,
    ) {}

    public function execute(StripeEvent $event): void
    {
        $type = $event->type;
        if (! in_array($type, self::HANDLED, true)) {
            Log::channel('billing')->info('Stripe Billing event recorded', ['event_id' => $event->id, 'type' => $type]);

            return;
        }

        $fresh = $this->gateway->event($event->id);
        $data = is_array($fresh['data'] ?? null) ? $fresh['data'] : [];
        $object = is_array($data['object'] ?? null) ? $data['object'] : [];

        match ($type) {
            'invoice.paid' => $this->invoicePaid($object),
            'invoice.payment_failed' => $this->recordFailedPayment->execute($object),
            'checkout.session.completed' => $this->checkoutCompleted($object),
            // A bank debit clears days after the Checkout: the purchase is granted when it does.
            'checkout.session.async_payment_succeeded' => $this->pluginPurchase->execute($object),
            'charge.refunded' => $this->refunded($object),
            default => $this->subscription(is_string($object['id'] ?? null) ? $object['id'] : ''),
        };
        Log::channel('billing')->info('Stripe Billing event handled', ['event_id' => $event->id, 'type' => $type]);
    }

    /** @param array<mixed> $invoice */
    private function invoicePaid(array $invoice): void
    {
        // An API account's invoice buys credits for its tenant; a pro's pays for a plugin's month.
        if ($this->grantCredits->execute($invoice) === [] && $this->pluginCredits->execute($invoice) > 0) {
            return;
        }

        $this->clearPastDue->execute($invoice);
    }

    /**
     * A finished Checkout keeps its card; a one-time plugin's also grants the plugin.
     *
     * @param  array<mixed>  $session
     */
    private function checkoutCompleted(array $session): void
    {
        $this->keepCard->execute($session);
        $this->pluginPurchase->execute($session);
    }

    /**
     * A refund comes off the developer's month, and a one-time plugin refunded in full stops being the pro's.
     *
     * @param  array<mixed>  $charge
     */
    private function refunded(array $charge): void
    {
        $this->pluginRefunds->execute($charge);
        $this->refundedPurchase->execute($charge);
    }

    /** A plugin or add-on subscription is a pro's; any other is an API account's plan. */
    private function subscription(string $id): void
    {
        $subscription = $this->gateway->subscription($id);
        if (! $this->syncPlugin->execute($subscription)) {
            $this->syncSubscription->execute($subscription);
        }
    }
}
