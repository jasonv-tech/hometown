<?php

declare(strict_types=1);

namespace App\Data\Billing;

/** A Stripe Checkout page as the API hands it out, kept while it is open so the same page is handed out again. */
final readonly class CheckoutPage
{
    public function __construct(
        public string $id,
        public string $url,
        public int $expiresAt,
        public int $amountTotal,
        public string $currency,
    ) {}

    /** @param array{id: string, url: string, expires_at: int, amount_total: int, currency: string} $page */
    public static function from(array $page): self
    {
        return new self($page['id'], $page['url'], $page['expires_at'], $page['amount_total'], $page['currency']);
    }

    /** @return array{id: string, url: string, expires_at: int, amount_total: int, currency: string} */
    public function toArray(): array
    {
        return ['id' => $this->id, 'url' => $this->url, 'expires_at' => $this->expiresAt, 'amount_total' => $this->amountTotal, 'currency' => $this->currency];
    }
}
