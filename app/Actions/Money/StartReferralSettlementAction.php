<?php

declare(strict_types=1);

namespace App\Actions\Money;

use App\Models\Money\ReferralSettlement;
use App\Models\StripeAccount;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Stripe\Checkout\Session;
use Stripe\StripeClient;

/**
 * A referral commission gets settled: the pro who did the job pays it by card through Stripe Checkout, sent straight
 * to the referrer's Stripe account with no fee for Hometown, or the referrer confirms it was paid to them directly.
 */
final readonly class StartReferralSettlementAction
{
    /** The Checkout URL to pay by card, or null when the referrer confirmed it was paid offline. */
    public function execute(ReferralSettlement $settlement, User $actor, string $method): ?string
    {
        return DB::transaction(function () use ($settlement, $actor, $method): ?string {
            $locked = ReferralSettlement::query()->lockForUpdate()->findOrFail($settlement->id);
            if (! in_array($locked->status, ['due', 'pending'], true)) {
                throw new RuntimeException('This commission is already settled.');
            }

            return $method === 'offline' ? $this->confirmOffline($locked, $actor) : $this->checkout($locked, $actor);
        });
    }

    /** Only the referrer, who is owed the money, can say it reached them; a card page still open is closed. */
    private function confirmOffline(ReferralSettlement $settlement, User $actor): null
    {
        if ($settlement->payee_user_id !== $actor->id) {
            throw new RuntimeException('Only the pro who is owed this commission can mark it paid.');
        }

        $open = $this->openSession($settlement);
        if ($open instanceof Session) {
            $this->stripe()->checkout->sessions->expire($open->id);
        }

        $settlement->forceFill(['method' => 'offline', 'status' => 'offline', 'settled_at' => now()])->save();
        $settlement->referral?->forceFill(['settlement_status' => 'offline'])->save();

        return null;
    }

    /** The card page for the payer: the one already open, or a new one once the last has expired. */
    private function checkout(ReferralSettlement $settlement, User $payer): string
    {
        if ($settlement->payer_user_id !== $payer->id) {
            throw new RuntimeException('This commission is not yours to pay.');
        }

        $open = $this->openSession($settlement);
        if ($open instanceof Session) {
            return (string) $open->url;
        }

        $payee = User::query()->findOrFail($settlement->payee_user_id);
        $destination = StripeAccount::query()->where('company_id', $payee->company?->id)->whereNull('disconnected_at')->value('account_id');
        if (! is_string($destination) || $destination === '') {
            throw new RuntimeException('The referrer has not connected Stripe yet. Pay them directly and they can mark it paid.');
        }

        $session = $this->stripe()->checkout->sessions->create([
            'mode' => 'payment',
            'line_items' => [['quantity' => 1, 'price_data' => ['currency' => strtolower($settlement->currency), 'unit_amount' => $settlement->amount_cents, 'product_data' => ['name' => 'Referral commission']]]],
            'payment_intent_data' => ['transfer_data' => ['destination' => $destination], 'application_fee_amount' => 0, 'metadata' => ['referral_settlement_id' => (string) $settlement->id]],
            'metadata' => ['referral_settlement_id' => (string) $settlement->id],
            'success_url' => url('/portal/contractor/referrals?settled=1'),
            'cancel_url' => url('/portal/contractor/referrals'),
        ], ['idempotency_key' => 'referral-settlement-'.$settlement->id.'-after-'.($settlement->stripe_checkout_session_id ?? 'none')]);
        $settlement->forceFill(['method' => 'stripe', 'status' => 'pending', 'stripe_checkout_session_id' => $session->id])->save();

        return (string) $session->url;
    }

    /** The settlement's card page while it can still be paid; a paid one stops a second page from opening. */
    private function openSession(ReferralSettlement $settlement): ?Session
    {
        if ($settlement->stripe_checkout_session_id === null) {
            return null;
        }

        $session = $this->stripe()->checkout->sessions->retrieve($settlement->stripe_checkout_session_id);
        if ($session->status === 'complete') {
            throw new RuntimeException('This commission was just paid by card. It shows as paid in a moment.');
        }

        return $session->status === 'open' ? $session : null;
    }

    private function stripe(): StripeClient
    {
        return new StripeClient(Typed::string(config('stripe.platform_secret')));
    }
}
