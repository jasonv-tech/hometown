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
 * Calls on usage.
 *
 * @api
 *
 * @phpstan-import-type Usage from Types
 */
final readonly class UsageResource
{
    public function __construct(private Transport $transport) {}

    /**
     * Requests, errors, credits and p95 latency, by day or route.
     *
     * @param 'day'|'route'|null $groupBy
     * @param array{timeout?: float} $options
     *
     * @return Usage
     */
    public function retrieve(?string $from = null, ?string $to = null, ?string $groupBy = null, array $options = []): array
    {
        /** @var Usage $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/usage',
            query: ['from' => $from, 'to' => $to, 'group_by' => $groupBy],
        ), $options);

        return $answer;
    }
}
