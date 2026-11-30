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
 * Calls on estimates.
 *
 * @api
 *
 * @phpstan-import-type CreateEstimate from Types
 * @phpstan-import-type Estimate from Types
 * @phpstan-import-type EstimateList from Types
 * @phpstan-import-type FollowUp from Types
 */
final readonly class EstimatesResource
{
    public function __construct(private Transport $transport) {}

    /**
     * Estimate a job.
     *
     * 10 credits for text or a conversation, 25 with photos. A priced, needs_detail, unsupported or
     * unclear answer spends them; any 4xx or 5xx does not. A test key never spends credits; input.text
     * starting with `sandbox:` answers from the sandbox.
     *
     * @param CreateEstimate $body
     * @param array{idempotency_key?: string, timeout?: float} $options
     *
     * @return Estimate
     */
    public function create(array $body, array $options = []): array
    {
        /** @var Estimate $answer */
        $answer = $this->transport->request(new Operation(
            method: 'POST',
            path: '/estimates',
            body: $body,
            idempotent: true,
        ), $options);

        return $answer;
    }

    /**
     * Delete an estimate.
     *
     * Deletes the estimate, its follow-ups and everything they held, at once. A follow-up carries the
     * text of the estimate it answers, so it is deleted with it. Deleting a follow-up leaves the
     * estimate it answered.
     *
     * @param array{timeout?: float} $options
     */
    public function delete(string $id, array $options = []): void
    {
        $this->transport->request(new Operation(
            method: 'DELETE',
            path: '/estimates/{id}',
            pathParams: ['id' => $id],
        ), $options);
    }

    /**
     * Answer an estimate's question and estimate again.
     *
     * 5 credits. The earlier exchange is carried over; send only what the customer says now.
     *
     * @param FollowUp $body
     * @param array{idempotency_key?: string, timeout?: float} $options
     *
     * @return Estimate
     */
    public function followUp(string $id, array $body, array $options = []): array
    {
        /** @var Estimate $answer */
        $answer = $this->transport->request(new Operation(
            method: 'POST',
            path: '/estimates/{id}/follow-up',
            pathParams: ['id' => $id],
            body: $body,
            idempotent: true,
        ), $options);

        return $answer;
    }

    /**
     * Get an estimate.
     *
     * @param array{timeout?: float} $options
     *
     * @return Estimate
     */
    public function retrieve(string $id, array $options = []): array
    {
        /** @var Estimate $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/estimates/{id}',
            pathParams: ['id' => $id],
        ), $options);

        return $answer;
    }

    /**
     * List estimates, newest first.
     *
     * @param 'priced'|'needs_detail'|'unsupported'|'unclear'|'processing'|'failed'|null $status
     * @param array{timeout?: float} $options
     *
     * @return EstimateList
     */
    public function list(?int $limit = null, ?string $startingAfter = null, ?string $status = null, ?string $from = null, ?string $to = null, array $options = []): array
    {
        /** @var EstimateList $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/estimates',
            query: ['limit' => $limit, 'starting_after' => $startingAfter, 'status' => $status, 'from' => $from, 'to' => $to],
        ), $options);

        return $answer;
    }
}
