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
 * Calls on customers.
 *
 * @api
 *
 * @phpstan-import-type CreateCustomer from Types
 * @phpstan-import-type Customer from Types
 * @phpstan-import-type CustomerList from Types
 * @phpstan-import-type EstimateList from Types
 * @phpstan-import-type UpdateCustomer from Types
 */
final readonly class CustomersResource
{
    public function __construct(private Transport $transport) {}

    /**
     * Create a customer.
     *
     * external_id is your own id for the customer and is unique in each environment. Phone and email
     * are stored encrypted. Customers and records share a cap of 50,000 per environment. Needs the
     * Records add-on and the `customers:write` scope.
     *
     * @param CreateCustomer $body
     * @param array{idempotency_key?: string, timeout?: float} $options
     *
     * @return Customer
     */
    public function create(array $body, array $options = []): array
    {
        /** @var Customer $answer */
        $answer = $this->transport->request(new Operation(
            method: 'POST',
            path: '/customers',
            body: $body,
            idempotent: true,
        ), $options);

        return $answer;
    }

    /**
     * Delete a customer.
     *
     * The customer is erased at once with its phone and email. Estimates linked to it stay and lose
     * the link. Needs the Records add-on and the `customers:write` scope.
     *
     * @param array{timeout?: float} $options
     */
    public function delete(string $id, array $options = []): void
    {
        $this->transport->request(new Operation(
            method: 'DELETE',
            path: '/customers/{id}',
            pathParams: ['id' => $id],
        ), $options);
    }

    /**
     * Get a customer.
     *
     * Needs the Records add-on and the `customers:write` scope.
     *
     * @param array{timeout?: float} $options
     *
     * @return Customer
     */
    public function retrieve(string $id, array $options = []): array
    {
        /** @var Customer $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/customers/{id}',
            pathParams: ['id' => $id],
        ), $options);

        return $answer;
    }

    /**
     * List a customer's estimates.
     *
     * Estimates created with this customer_id, and their follow-ups, newest first. Needs the Records
     * add-on and the `customers:write` scope.
     *
     * @param array{timeout?: float} $options
     *
     * @return EstimateList
     */
    public function listEstimates(string $id, ?int $limit = null, ?string $startingAfter = null, array $options = []): array
    {
        /** @var EstimateList $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/customers/{id}/estimates',
            pathParams: ['id' => $id],
            query: ['limit' => $limit, 'starting_after' => $startingAfter],
        ), $options);

        return $answer;
    }

    /**
     * List customers.
     *
     * The customers of the key's environment, newest first. Needs the Records add-on and the
     * `customers:write` scope.
     *
     * @param array{timeout?: float} $options
     *
     * @return CustomerList
     */
    public function list(?int $limit = null, ?string $startingAfter = null, ?string $externalId = null, array $options = []): array
    {
        /** @var CustomerList $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/customers',
            query: ['limit' => $limit, 'starting_after' => $startingAfter, 'external_id' => $externalId],
        ), $options);

        return $answer;
    }

    /**
     * Update a customer.
     *
     * Send only the fields to change; null clears a field. Needs the Records add-on and the
     * `customers:write` scope.
     *
     * @param UpdateCustomer $body
     * @param array{timeout?: float} $options
     *
     * @return Customer
     */
    public function update(string $id, array $body, array $options = []): array
    {
        /** @var Customer $answer */
        $answer = $this->transport->request(new Operation(
            method: 'PATCH',
            path: '/customers/{id}',
            pathParams: ['id' => $id],
            body: $body,
        ), $options);

        return $answer;
    }
}
