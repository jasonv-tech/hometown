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
 * Calls on jobs.
 *
 * @api
 *
 * @phpstan-import-type Job from Types
 * @phpstan-import-type JobList from Types
 * @phpstan-import-type WriteJob from Types
 */
final readonly class JobsResource
{
    public function __construct(private Transport $transport) {}

    /**
     * Create a job.
     *
     * A job in the pro's app; scheduled_at without an offset is read in the company's time zone. Needs
     * the `jobs:write` scope.
     *
     * @param  WriteJob  $body
     * @param  array{timeout?: float}  $options
     * @return Job
     */
    public function create(array $body, array $options = []): array
    {
        /** @var Job $answer */
        $answer = $this->transport->request(new Operation(
            method: 'POST',
            path: '/jobs',
            body: $body,
        ), $options);

        return $answer;
    }

    /**
     * Get a job.
     *
     * One job of the pro. Needs the `jobs:read` scope.
     *
     * @param  array{timeout?: float}  $options
     * @return Job
     */
    public function retrieve(string $id, array $options = []): array
    {
        /** @var Job $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/jobs/{id}',
            pathParams: ['id' => $id],
        ), $options);

        return $answer;
    }

    /**
     * List a job's photos.
     *
     * Signed links, valid for 15 minutes. Needs the `jobs:read` scope.
     *
     * @param  array{timeout?: float}  $options
     */
    public function listPhotos(string $id, array $options = []): void
    {
        $this->transport->request(new Operation(
            method: 'GET',
            path: '/jobs/{id}/photos',
            pathParams: ['id' => $id],
        ), $options);
    }

    /**
     * List jobs.
     *
     * The pro's jobs, newest first. Needs the `jobs:read` scope.
     *
     * @param  array{timeout?: float}  $options
     * @return JobList
     */
    public function list(?int $limit = null, ?string $startingAfter = null, ?string $updatedSince = null, array $options = []): array
    {
        /** @var JobList $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/jobs',
            query: ['limit' => $limit, 'starting_after' => $startingAfter, 'updated_since' => $updatedSince],
        ), $options);

        return $answer;
    }

    /**
     * Update a job.
     *
     * Changes the fields sent. Needs the `jobs:write` scope.
     *
     * @param  WriteJob  $body
     * @param  array{timeout?: float}  $options
     * @return Job
     */
    public function update(string $id, array $body, array $options = []): array
    {
        /** @var Job $answer */
        $answer = $this->transport->request(new Operation(
            method: 'PATCH',
            path: '/jobs/{id}',
            pathParams: ['id' => $id],
            body: $body,
        ), $options);

        return $answer;
    }
}
