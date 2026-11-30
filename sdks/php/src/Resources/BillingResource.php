<?php

// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT
// Generated from the Hometown API contract 2026-10-05. Do not edit.

declare(strict_types=1);

namespace Hometown\Estimator\Resources;

use Hometown\Estimator\Http\Operation;
use Hometown\Estimator\Http\Transport;
use Hometown\Estimator\Types;

/**
 * Calls on billing.
 *
 * @api
 *
 * @phpstan-import-type CheckoutSession from Types
 * @phpstan-import-type CreateCheckoutSession from Types
 */
final readonly class BillingResource
{
    public function __construct(private Transport $transport) {}

    /**
     * Open a Checkout page.
     *
     * Opens a Stripe Checkout page to buy a credit pack, the Business plan or the Records add-on. Send
     * the buyer to `url`. Credits arrive when the invoice is paid, a few seconds after the payment,
     * and never when the page returns. Needs a live key with the `billing:manage` scope and a billing
     * profile with the legal name, address and country, which the dashboard keeps. A plan the account
     * already has answers 409 `plan_active`; while a page for a plan is open, the same page is
     * returned.
     *
     * @param CreateCheckoutSession $body
     * @param array{idempotency_key?: string, timeout?: float} $options
     *
     * @return CheckoutSession
     */
    public function createCheckout(array $body, array $options = []): array
    {
        /** @var CheckoutSession $answer */
        $answer = $this->transport->request(new Operation(
            method: 'POST',
            path: '/billing/checkout',
            body: $body,
            idempotent: true,
        ), $options);

        return $answer;
    }
}
