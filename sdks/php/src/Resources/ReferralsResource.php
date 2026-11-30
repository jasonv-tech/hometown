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
 * Calls on referrals.
 *
 * @api
 *
 * @phpstan-import-type Referral from Types
 * @phpstan-import-type ReferralList from Types
 * @phpstan-import-type WriteReferral from Types
 */
final readonly class ReferralsResource
{
    public function __construct(private Transport $transport) {}

    /**
     * Accept a referral.
     *
     * Takes the job and agrees to its commission. Needs the `social:write` scope.
     *
     * @param  array{timeout?: float}  $options
     * @return Referral
     */
    public function accept(string $id, array $options = []): array
    {
        /** @var Referral $answer */
        $answer = $this->transport->request(new Operation(
            method: 'POST',
            path: '/referrals/{id}/accept',
            pathParams: ['id' => $id],
        ), $options);

        return $answer;
    }

    /**
     * Refer a job.
     *
     * Hands a job to a connection, with a commission of at most 20 %. Needs the `social:write` scope.
     *
     * @param  WriteReferral  $body
     * @param  array{timeout?: float}  $options
     * @return Referral
     */
    public function create(array $body, array $options = []): array
    {
        /** @var Referral $answer */
        $answer = $this->transport->request(new Operation(
            method: 'POST',
            path: '/referrals',
            body: $body,
        ), $options);

        return $answer;
    }

    /**
     * List referrals.
     *
     * Jobs the pro sent or got from a connection. Needs the `social:read` scope.
     *
     * @param  array{timeout?: float}  $options
     * @return ReferralList
     */
    public function list(?int $limit = null, ?string $startingAfter = null, array $options = []): array
    {
        /** @var ReferralList $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/referrals',
            query: ['limit' => $limit, 'starting_after' => $startingAfter],
        ), $options);

        return $answer;
    }
}
