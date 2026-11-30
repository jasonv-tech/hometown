<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhooks;

use App\Actions\Billing\ProcessStripeEventOnceAction;
use App\Actions\Billing\RecordStripeEventAction;
use App\Actions\Crm\RecordActivityAction;
use App\Actions\Payments\RecordRefundedTotalAction;
use App\Enums\PaymentStatus;
use App\Events\Crm\PaymentReceived;
use App\Events\Invoices\InvoiceRefunded;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\StripeAccount;
use App\Support\StripeValue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Stripe\Event;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use Throwable;
use UnexpectedValueException;

/**
 * The only handler of Stripe Connect events. Each event is recorded before it is handled and
 * marked processed once the handler finished; a handler that fails answers 500, and Stripe's retry
 * handles the event again.
 */
final class StripeWebhookController extends Controller
{
    public function __construct(
        private readonly RecordRefundedTotalAction $recordRefundedTotalAction,
        private readonly RecordActivityAction $recordActivityAction,
        private readonly RecordStripeEventAction $recordEvent,
        private readonly ProcessStripeEventOnceAction $processOnce,
    ) {}

    public function handle(Request $request): JsonResponse
    {
        $signature = (string) $request->header('Stripe-Signature', '');
        $secret = config('stripe.webhook_secret');
        if (! is_string($secret) || $secret === '' || $signature === '') {
            return response()->json(['error' => 'Missing signature or secret'], 400);
        }

        try {
            $event = Webhook::constructEvent($request->getContent(), $signature, $secret);
        } catch (SignatureVerificationException) {
            $this->log('warning', 'Stripe webhook signature verification failed.');

            return response()->json(['error' => 'Invalid signature'], 400);
        } catch (UnexpectedValueException $invalid) {
            $this->log('error', 'Stripe webhook parse error.', ['message' => $invalid->getMessage()]);

            return response()->json(['error' => 'Invalid payload'], 400);
        }

        if (! $this->recordEvent->execute($event->id, $event->type, 'connect')) {
            return response()->json(['received' => true, 'duplicate' => true]);
        }

        try {
            $this->processOnce->execute($event->id, 'connect', fn () => $this->route($event));
        } catch (Throwable $throwable) {
            $this->log('error', "Stripe webhook handler failed for {$event->type}; Stripe will retry.", ['event_id' => $event->id, 'message' => $throwable->getMessage()]);

            return response()->json(['error' => 'Handler failed'], 500);
        }

        return response()->json(['received' => true]);
    }

    private function route(Event $event): void
    {
        $raw = $event->toArray();
        $object = StripeValue::object(StripeValue::object($raw['data'] ?? null)['object'] ?? null);
        $account = StripeValue::text($raw['account'] ?? null);

        match ($event->type) {
            'payment_intent.succeeded' => $this->paymentSucceeded($object),
            'payment_intent.payment_failed' => $this->paymentFailed($object),
            'charge.refunded' => $this->chargeRefunded($object),
            'account.updated' => $this->accountUpdated($account !== '' ? $account : StripeValue::text($object['id'] ?? null), $object),
            'account.application.deauthorized' => $this->accountDeauthorized($account),
            default => $this->log('info', "Unhandled Stripe event: {$event->type}"),
        };
    }

    /** @param array<string, mixed> $intent */
    private function paymentSucceeded(array $intent): void
    {
        $payment = $this->paymentOf(StripeValue::text($intent['id'] ?? null), 'succeeded intent');
        if (! $payment instanceof Payment || $payment->status === PaymentStatus::Succeeded) {
            return;
        }

        $card = StripeValue::object(StripeValue::object($intent['payment_method_details'] ?? null)['card'] ?? null);
        $payment->update([
            'status' => PaymentStatus::Succeeded->value,
            'method_brand' => StripeValue::textOrNull($card['brand'] ?? null),
            'method_last4' => StripeValue::textOrNull($card['last4'] ?? null),
            'processed_at' => now(),
            'payload' => $intent,
        ]);
        $this->recordActivityAction->execute(
            kind: 'payment.received',
            subject: $payment,
            companyId: $payment->company_id,
            actorType: 'system',
            summary: "Payment of \${$this->dollars($payment->amount_cents)} received via {$payment->method_brand} ••{$payment->method_last4}",
            payload: ['provider_payment_id' => $intent['id'] ?? null],
        );
        event(new PaymentReceived($payment));
        $this->log('info', 'Payment succeeded.', ['payment_id' => $payment->id]);
    }

    /** @param array<string, mixed> $intent */
    private function paymentFailed(array $intent): void
    {
        $payment = $this->paymentOf(StripeValue::text($intent['id'] ?? null), 'failed intent');
        if (! $payment instanceof Payment) {
            return;
        }

        $payment->update(['status' => PaymentStatus::Failed->value, 'payload' => $intent]);
        $this->recordActivityAction->execute(
            kind: 'payment.failed',
            subject: $payment,
            companyId: $payment->company_id,
            actorType: 'system',
            summary: "Payment of \${$this->dollars($payment->amount_cents)} failed",
            payload: ['error' => $intent['last_payment_error'] ?? null],
        );
        $this->log('info', 'Payment failed.', ['payment_id' => $payment->id]);
    }

    /**
     * Stripe reports the running totals on the charge: a partial refund leaves the invoice with a
     * balance, so it is PartiallyRefunded, not Refunded.
     *
     * @param  array<string, mixed>  $charge
     */
    private function chargeRefunded(array $charge): void
    {
        $payment = $this->paymentOf(StripeValue::text($charge['payment_intent'] ?? null), 'refunded charge');
        if (! $payment instanceof Payment) {
            return;
        }

        $amount = StripeValue::int($charge['amount'] ?? 0);
        $refunded = StripeValue::int($charge['amount_refunded'] ?? 0);
        $fullyRefunded = $amount > 0 && $refunded >= $amount;
        $payment->update(['status' => ($fullyRefunded ? PaymentStatus::Refunded : PaymentStatus::PartiallyRefunded)->value]);
        $this->recordRefundedTotalAction->execute($payment, $refunded);
        if ($payment->invoice_id !== null) {
            event(new InvoiceRefunded('invoice', (int) $payment->invoice_id, max(0, $amount - $refunded)));
        }

        $this->log('info', 'Payment refunded.', ['payment_id' => $payment->id, 'full' => $fullyRefunded]);
    }

    /** @param array<string, mixed> $account */
    private function accountUpdated(string $accountId, array $account): void
    {
        $stripeAccount = $this->accountOf($accountId, 'account.updated');
        if (! $stripeAccount instanceof StripeAccount) {
            return;
        }

        $stripeAccount->update([
            'charges_enabled' => $account['charges_enabled'] ?? $stripeAccount->charges_enabled,
            'payouts_enabled' => $account['payouts_enabled'] ?? $stripeAccount->payouts_enabled,
            'details_submitted' => $account['details_submitted'] ?? $stripeAccount->details_submitted,
            'requirements' => $account['requirements'] ?? $stripeAccount->requirements,
            'last_synced_at' => now(),
        ]);
        $this->log('info', 'StripeAccount synced.', ['account' => $accountId]);
    }

    private function accountDeauthorized(string $accountId): void
    {
        $stripeAccount = $this->accountOf($accountId, 'deauthorization');
        if (! $stripeAccount instanceof StripeAccount) {
            return;
        }

        $stripeAccount->update(['disconnected_at' => now()]);
        $this->log('info', 'StripeAccount deauthorized.', ['account' => $accountId]);
    }

    private function paymentOf(string $providerId, string $for): ?Payment
    {
        $payment = $providerId === '' ? null : Payment::query()->where('provider_payment_id', $providerId)->first();
        if ($payment === null) {
            $this->log('warning', "Payment not found for {$for}.", ['provider_id' => $providerId]);
        }

        return $payment;
    }

    private function accountOf(string $accountId, string $for): ?StripeAccount
    {
        $stripeAccount = $accountId === '' ? null : StripeAccount::query()->where('account_id', $accountId)->first();
        if ($stripeAccount === null) {
            $this->log('warning', "StripeAccount not found for {$for}.", ['account' => $accountId]);
        }

        return $stripeAccount;
    }

    private function dollars(int $cents): string
    {
        return number_format(abs($cents) / 100, 2);
    }

    /**
     * To the "stripe" log channel when there is one, otherwise the default.
     *
     * @param  array<string, mixed>  $context
     */
    private function log(string $level, string $message, array $context = []): void
    {
        $channels = config('logging.channels');
        Log::channel(is_array($channels) && array_key_exists('stripe', $channels) ? 'stripe' : null)->log($level, "[StripeWebhook] {$message}", $context);
    }
}
