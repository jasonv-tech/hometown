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
 * Calls on availability.
 *
 * @api
 *
 * @phpstan-import-type Availability from Types
 * @phpstan-import-type WriteAvailability from Types
 */
final readonly class AvailabilityResource
{
    public function __construct(private Transport $transport) {}

    /**
     * Get availability.
     *
     * The weekly hours and what is booked or blocked between from and to. Needs the `schedule:read`
     * scope.
     *
     * @param  array{timeout?: float}  $options
     * @return Availability
     */
    public function retrieve(?string $from = null, ?string $to = null, array $options = []): array
    {
        /** @var Availability $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/availability',
            query: ['from' => $from, 'to' => $to],
        ), $options);

        return $answer;
    }

    /**
     * Set the weekly hours.
     *
     * Replaces the weekly hours. Needs the `schedule:write` scope.
     *
     * @param  WriteAvailability  $body
     * @param  array{timeout?: float}  $options
     * @return Availability
     */
    public function put(array $body, array $options = []): array
    {
        /** @var Availability $answer */
        $answer = $this->transport->request(new Operation(
            method: 'PUT',
            path: '/availability',
            body: $body,
        ), $options);

        return $answer;
    }
}
