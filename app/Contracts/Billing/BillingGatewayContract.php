<?php

declare(strict_types=1);

namespace App\Contracts\Billing;

use App\Data\Billing\BillingAccount;
use App\Domain\Billing\TaxIdRejected;
use App\Domain\Billing\TopUpDeclined;
use DateTimeInterface;

/**
 * Everything the Estimate API's billing asks of Stripe, and nothing an API call waits on: the
 * ledger authorizes each request on its own (ADR-04). Calls name the Stripe customer by its id.
 */
interface BillingGatewayContract
{
    /** A Stripe customer for the account; the caller keeps the id. */
    public function createCustomer(BillingAccount $account): string;

    /** Name, address and tax status on the Stripe customer, for invoices and the tax. */
    public function syncTaxProfile(string $customerId, BillingAccount $account): void;

    /**
     * A Checkout page for a credit pack (a payment that leaves an invoice) or a plan (a subscription), charged in the
     * account's currency: left to Stripe, a price with currency options follows where the buyer is.
     *
     * @param  array<string, string>  $metadata
     * @return array{id: string, url: string, expires_at: int, amount_total: int, currency: string}
     */
    public function checkout(string $customerId, string $product, string $currency, string $successUrl, string $cancelUrl, array $metadata): array;

    /**
     * A Checkout page for a pro's monthly plugin or add-on bundle: the price names its feature in metadata, and
     * the subscription carries the pro in metadata.user_id.
     *
     * @return array{id: string, url: string}
     */
    public function pluginCheckout(string $customerId, string $priceId, int $userId, string $successUrl, string $cancelUrl): array;

    /**
     * A Checkout page that sells a pro a plugin once. It makes an invoice, so the sale reaches the developer's month
     * and a refund comes off it the way a subscription's does; the payment names the pro and the feature it buys.
     *
     * @return array{id: string, url: string}
     */
    public function pluginPurchase(string $customerId, string $priceId, int $userId, string $feature, string $successUrl, string $cancelUrl): array;

    /** @return array{id: string, url: string} A Checkout page that only saves a card. */
    public function setupCard(string $customerId, string $currency, string $successUrl, string $cancelUrl): array;

    /**
     * The card a completed Checkout saved, made the customer's default for invoices so a top-up can
     * charge it later; false when the session saved none.
     */
    public function keepCardFrom(string $customerId, string $checkoutSessionId): bool;

    /** The Stripe billing portal, where the customer sees invoices and changes the card. */
    public function portalUrl(string $customerId, string $returnUrl): string;

    /**
     * A tax id on the Stripe customer, so invoices carry it; the caller keeps its id.
     *
     * @throws TaxIdRejected
     */
    public function addTaxId(string $customerId, string $country, string $value): string;

    public function removeTaxId(string $customerId, string $taxIdId): void;

    /**
     * Bills a pack to the saved card now: an invoice that, once paid, credits like any other. A card
     * the bank declines leaves no open invoice behind.
     *
     * @param  array<string, string>  $metadata
     *
     * @throws TopUpDeclined
     */
    public function chargeTopUp(string $customerId, string $pack, array $metadata, string $idempotencyKey): string;

    /** One meter event; Stripe counts an identifier once, so a resend is harmless. */
    public function sendMeterEvent(string $customerId, int $credits, string $identifier, DateTimeInterface $at): void;

    /** The live customers and records the Records add-on bills: the month's highest count, sent once a day. */
    public function sendRecordsStored(string $customerId, int $count, string $identifier, DateTimeInterface $at): void;

    /** A Credit Grant worth $credits credits, which Stripe applies to the metered usage; one per key. */
    public function grantCredits(string $customerId, int $credits, string $currency, string $category, ?DateTimeInterface $expiresAt, string $name, string $idempotencyKey): string;

    /** What the meter counted for the customer in [from, to). */
    public function meteredCredits(string $customerId, DateTimeInterface $from, DateTimeInterface $to): int;

    /**
     * An event as Stripe has it now, read back by id rather than trusted from the webhook body.
     *
     * @return array<mixed>
     */
    public function event(string $id): array;

    /**
     * A subscription as Stripe has it now, whatever order its events arrive in.
     *
     * @return array<mixed>
     */
    public function subscription(string $id): array;

    /**
     * The invoice a payment paid, with its lines, or null when it paid none (a top-up, a commission).
     *
     * @return array<mixed>|null
     */
    public function invoiceOfPayment(string $paymentIntentId): ?array;
}
