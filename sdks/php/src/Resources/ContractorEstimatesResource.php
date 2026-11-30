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
 * Calls on contractor estimates.
 *
 * @api
 *
 * @phpstan-import-type ContractorEstimate from Types
 * @phpstan-import-type ContractorEstimateList from Types
 * @phpstan-import-type WriteContractorEstimate from Types
 */
final readonly class ContractorEstimatesResource
{
    public function __construct(private Transport $transport) {}

    /**
     * Draft an estimate.
     *
     * A draft the pro reviews in the app before sending. Needs the `estimates:write` scope.
     *
     * @param  WriteContractorEstimate  $body
     * @param  array{timeout?: float}  $options
     * @return ContractorEstimate
     */
    public function create(array $body, array $options = []): array
    {
        /** @var ContractorEstimate $answer */
        $answer = $this->transport->request(new Operation(
            method: 'POST',
            path: '/contractor-estimates',
            body: $body,
        ), $options);

        return $answer;
    }

    /**
     * Get one of the pro's estimates.
     *
     * One estimate of the pro. Needs the `estimates:read` scope.
     *
     * @param  array{timeout?: float}  $options
     * @return ContractorEstimate
     */
    public function retrieve(string $id, array $options = []): array
    {
        /** @var ContractorEstimate $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/contractor-estimates/{id}',
            pathParams: ['id' => $id],
        ), $options);

        return $answer;
    }

    /**
     * List estimates.
     *
     * The estimates the pro sent or drafted. Needs the `estimates:read` scope.
     *
     * @param  array{timeout?: float}  $options
     * @return ContractorEstimateList
     */
    public function list(?int $limit = null, ?string $startingAfter = null, array $options = []): array
    {
        /** @var ContractorEstimateList $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/contractor-estimates',
            query: ['limit' => $limit, 'starting_after' => $startingAfter],
        ), $options);

        return $answer;
    }
}
