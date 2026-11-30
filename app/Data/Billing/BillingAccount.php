<?php

declare(strict_types=1);

namespace App\Data\Billing;

/** What Stripe is told about who pays: for its customer, its invoices and the tax. */
final readonly class BillingAccount
{
    /**
     * @param  array{line1?: string, line2?: string, city?: string, region?: string, postal_code?: string, country?: string}|null  $address
     */
    public function __construct(
        public int $id,
        public string $email,
        public string $country,
        public string $currency,
        public ?string $legalName = null,
        public ?array $address = null,
        public bool $taxExempt = false,
    ) {}
}
