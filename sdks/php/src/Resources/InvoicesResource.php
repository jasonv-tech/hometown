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
 * Calls on invoices.
 *
 * @api
 *
 * @phpstan-import-type Invoice from Types
 * @phpstan-import-type InvoiceList from Types
 */
final readonly class InvoicesResource
{
    public function __construct(private Transport $transport) {}

    /**
     * Get an invoice.
     *
     * One invoice of the pro. Needs the `estimates:read` scope.
     *
     * @param  array{timeout?: float}  $options
     * @return Invoice
     */
    public function retrieve(string $id, array $options = []): array
    {
        /** @var Invoice $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/invoices/{id}',
            pathParams: ['id' => $id],
        ), $options);

        return $answer;
    }

    /**
     * List invoices.
     *
     * The pro's invoices, newest first. Needs the `estimates:read` scope.
     *
     * @param  array{timeout?: float}  $options
     * @return InvoiceList
     */
    public function list(?int $limit = null, ?string $startingAfter = null, array $options = []): array
    {
        /** @var InvoiceList $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/invoices',
            query: ['limit' => $limit, 'starting_after' => $startingAfter],
        ), $options);

        return $answer;
    }
}
