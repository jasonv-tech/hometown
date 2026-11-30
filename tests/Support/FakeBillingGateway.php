<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Contracts\Billing\BillingGatewayContract;
use App\Data\Billing\BillingAccount;
use App\Domain\Billing\TaxIdKind;
use App\Domain\Billing\TaxIdRejected;
use App\Domain\Billing\TopUpDeclined;
use DateTimeInterface;
use Override;
use RuntimeException;

/** Stripe for the billing tests: every call is written down, and what Stripe would answer is set by the test. */
final class FakeBillingGateway implements BillingGatewayContract
{
    /** @var list<BillingAccount> */
    public array $created = [];

    /** @var list<array{customer: string, account: BillingAccount}> */
    public array $taxSyncs = [];

    /** @var list<array{customer: string, product: string, currency: string, metadata: array<string, string>, success: string, cancel: string}> */
    public array $checkouts = [];

    /** @var array<string, array{customer: string, value: int, at: int, event: string}> keyed by identifier, as Stripe dedupes */
    public array $meterEvents = [];

    /** @var list<array{customer: string, credits: int, currency: string, category: string, expires: int|null, name: string}> */
    public array $grants = [];

    /** @var array<string, string> grant ids by idempotency key, as Stripe replays a key */
    public array $grantKeys = [];

    /** @var list<array{customer: string, pack: string, metadata: array<string, string>}> */
    public array $topUps = [];

    /** @var array<string, string> top-up invoices by idempotency key, as Stripe replays a key */
    public array $topUpKeys = [];

    /** @var list<string> top-up invoices voided after a decline */
    public array $voided = [];

    /** @var array<string, array{customer: string, type: string, value: string}> tax ids by id */
    public array $taxIds = [];

    /** @var array<string, array<string, mixed>> subscriptions as Stripe has them now, by id */
    public array $subscriptions = [];

    /** @var array<string, array<mixed>> the invoice each payment intent paid */
    public array $invoicesByPayment = [];

    /** @var list<list<string|int>> the other calls: name and their arguments */
    public array $calls = [];

    /** @var array<string, int> what the meter counted, by Stripe customer */
    public array $metered = [];

    /** @var array<string, array<string, mixed>> events as Stripe has them, by id */
    public array $events = [];

    public bool $meterDown = false;

    public bool $savesCard = true;

    public bool $declinesCard = false;

    public bool $grantsFail = false;

    public bool $rejectsTaxId = false;

    #[Override]
    public function createCustomer(BillingAccount $account): string
    {
        $this->created[] = $account;

        return 'cus_fake'.count($this->created);
    }

    #[Override]
    public function syncTaxProfile(string $customerId, BillingAccount $account): void
    {
        $this->taxSyncs[] = ['customer' => $customerId, 'account' => $account];
    }

    /** @return array{id: string, url: string, expires_at: int, amount_total: int, currency: string} */
    #[Override]
    public function checkout(string $customerId, string $product, string $currency, string $successUrl, string $cancelUrl, array $metadata): array
    {
        $this->checkouts[] = ['customer' => $customerId, 'product' => $product, 'currency' => $currency, 'metadata' => $metadata, 'success' => $successUrl, 'cancel' => $cancelUrl];
        $n = count($this->checkouts);

        return ['id' => 'cs_test_'.$n, 'url' => 'https://checkout.stripe.com/c/pay/cs_test_'.$n, 'expires_at' => 1_800_000_000, 'amount_total' => 9000, 'currency' => strtoupper($currency)];
    }

    /** @return array{id: string, url: string} */
    #[Override]
    public function pluginCheckout(string $customerId, string $priceId, int $userId, string $successUrl, string $cancelUrl): array
    {
        $this->calls[] = ['pluginCheckout', $customerId, $priceId, $userId];

        return ['id' => 'cs_test_plugin_'.$userId, 'url' => 'https://checkout.stripe.com/c/pay/cs_test_plugin_'.$userId];
    }

    /** @return array{id: string, url: string} */
    #[Override]
    public function pluginPurchase(string $customerId, string $priceId, int $userId, string $feature, string $successUrl, string $cancelUrl): array
    {
        $this->calls[] = ['pluginPurchase', $customerId, $priceId, $userId, $feature];

        return ['id' => 'cs_test_purchase_'.$userId, 'url' => 'https://checkout.stripe.com/c/pay/cs_test_purchase_'.$userId];
    }

    /** @return array{id: string, url: string} */
    #[Override]
    public function setupCard(string $customerId, string $currency, string $successUrl, string $cancelUrl): array
    {
        $this->calls[] = ['setupCard', $customerId, $currency, $successUrl, $cancelUrl];

        return ['id' => 'cs_setup', 'url' => 'https://checkout.stripe.com/c/pay/cs_setup'];
    }

    #[Override]
    public function keepCardFrom(string $customerId, string $checkoutSessionId): bool
    {
        $this->calls[] = ['keepCardFrom', $customerId, $checkoutSessionId];

        return $this->savesCard;
    }

    #[Override]
    public function portalUrl(string $customerId, string $returnUrl): string
    {
        $this->calls[] = ['portalUrl', $customerId, $returnUrl];

        return 'https://billing.stripe.com/p/session/test';
    }

    #[Override]
    public function addTaxId(string $customerId, string $country, string $value): string
    {
        if ($this->rejectsTaxId) {
            throw new TaxIdRejected('Invalid value for '.$country);
        }

        $kind = TaxIdKind::for($country, $value);
        $id = 'txi_'.(count($this->taxIds) + 1);
        $this->taxIds[$id] = ['customer' => $customerId, 'type' => $kind->type, 'value' => $kind->value];

        return $id;
    }

    #[Override]
    public function removeTaxId(string $customerId, string $taxIdId): void
    {
        if (($this->taxIds[$taxIdId]['customer'] ?? null) === $customerId) {
            unset($this->taxIds[$taxIdId]);
        }
    }

    #[Override]
    public function chargeTopUp(string $customerId, string $pack, array $metadata, string $idempotencyKey): string
    {
        if (isset($this->topUpKeys[$idempotencyKey])) {
            return $this->topUpKeys[$idempotencyKey];
        }

        $this->topUps[] = ['customer' => $customerId, 'pack' => $pack, 'metadata' => $metadata];
        $invoice = 'in_topup'.count($this->topUps);
        if ($this->declinesCard) {
            $this->voided[] = $invoice;

            throw new TopUpDeclined($invoice, 'Your card was declined.');
        }

        return $this->topUpKeys[$idempotencyKey] = $invoice;
    }

    #[Override]
    public function sendMeterEvent(string $customerId, int $credits, string $identifier, DateTimeInterface $at): void
    {
        if ($this->meterDown) {
            throw new RuntimeException('Stripe is down');
        }

        $this->meterEvents[$identifier] ??= ['customer' => $customerId, 'value' => $credits, 'at' => $at->getTimestamp(), 'event' => 'credits'];
    }

    #[Override]
    public function sendRecordsStored(string $customerId, int $count, string $identifier, DateTimeInterface $at): void
    {
        if ($this->meterDown) {
            throw new RuntimeException('Stripe is down');
        }

        $this->meterEvents[$identifier] ??= ['customer' => $customerId, 'value' => $count, 'at' => $at->getTimestamp(), 'event' => 'records'];
    }

    #[Override]
    public function grantCredits(string $customerId, int $credits, string $currency, string $category, ?DateTimeInterface $expiresAt, string $name, string $idempotencyKey): string
    {
        if ($this->grantsFail) {
            throw new RuntimeException('Stripe is down');
        }

        if (! isset($this->grantKeys[$idempotencyKey])) {
            $this->grants[] = ['customer' => $customerId, 'credits' => $credits, 'currency' => $currency, 'category' => $category, 'expires' => $expiresAt?->getTimestamp(), 'name' => $name];
            $this->grantKeys[$idempotencyKey] = 'credgr_'.count($this->grants);
        }

        return $this->grantKeys[$idempotencyKey];
    }

    #[Override]
    public function meteredCredits(string $customerId, DateTimeInterface $from, DateTimeInterface $to): int
    {
        $this->calls[] = ['meteredCredits', $customerId, $from->format(DATE_ATOM), $to->format(DATE_ATOM)];

        return $this->metered[$customerId] ?? 0;
    }

    #[Override]
    public function event(string $id): array
    {
        return $this->events[$id] ?? throw new RuntimeException("No event {$id}");
    }

    #[Override]
    public function subscription(string $id): array
    {
        return $this->subscriptions[$id] ?? throw new RuntimeException("No subscription {$id}");
    }

    #[Override]
    public function invoiceOfPayment(string $paymentIntentId): ?array
    {
        return $this->invoicesByPayment[$paymentIntentId] ?? null;
    }
}
