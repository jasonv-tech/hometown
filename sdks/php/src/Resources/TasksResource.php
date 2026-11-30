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
 * Calls on tasks.
 *
 * @api
 *
 * @phpstan-import-type TaskList from Types
 */
final readonly class TasksResource
{
    public function __construct(private Transport $transport) {}

    /**
     * The jobs that can be priced in a region.
     *
     * @param array{timeout?: float} $options
     *
     * @return TaskList
     */
    public function list(?string $region = null, ?int $limit = null, ?string $startingAfter = null, array $options = []): array
    {
        /** @var TaskList $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/tasks',
            query: ['region' => $region, 'limit' => $limit, 'starting_after' => $startingAfter],
        ), $options);

        return $answer;
    }
}
