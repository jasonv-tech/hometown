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
 * Calls on mileage.
 *
 * @api
 *
 * @phpstan-import-type MileageList from Types
 */
final readonly class MileageResource
{
    public function __construct(private Transport $transport) {}

    /**
     * List mileage.
     *
     * The pro's trips, newest first. Needs the `estimates:read` scope.
     *
     * @param  array{timeout?: float}  $options
     * @return MileageList
     */
    public function list(?int $limit = null, ?string $startingAfter = null, array $options = []): array
    {
        /** @var MileageList $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/mileage',
            query: ['limit' => $limit, 'starting_after' => $startingAfter],
        ), $options);

        return $answer;
    }
}
