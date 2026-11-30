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
 * Calls on records.
 *
 * @api
 *
 * @phpstan-import-type PutRecord from Types
 * @phpstan-import-type Record from Types
 * @phpstan-import-type RecordList from Types
 */
final readonly class RecordsResource
{
    public function __construct(private Transport $transport) {}

    /**
     * Delete a record.
     *
     * The record is erased at once. Needs the Records add-on and the `records:write` scope.
     *
     * @param array{timeout?: float} $options
     */
    public function delete(string $collection, string $id, array $options = []): void
    {
        $this->transport->request(new Operation(
            method: 'DELETE',
            path: '/records/{collection}/{id}',
            pathParams: ['collection' => $collection, 'id' => $id],
        ), $options);
    }

    /**
     * Get a record.
     *
     * Needs the Records add-on and the `records:read` scope.
     *
     * @param array{timeout?: float} $options
     *
     * @return Record
     */
    public function retrieve(string $collection, string $id, array $options = []): array
    {
        /** @var Record $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/records/{collection}/{id}',
            pathParams: ['collection' => $collection, 'id' => $id],
        ), $options);

        return $answer;
    }

    /**
     * List records.
     *
     * The records of a collection in the key's environment, by id in ascending order. Needs the
     * Records add-on and the `records:read` scope.
     *
     * @param array{timeout?: float} $options
     *
     * @return RecordList
     */
    public function list(string $collection, ?int $limit = null, ?string $startingAfter = null, array $options = []): array
    {
        /** @var RecordList $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/records/{collection}',
            pathParams: ['collection' => $collection],
            query: ['limit' => $limit, 'starting_after' => $startingAfter],
        ), $options);

        return $answer;
    }

    /**
     * Create or replace a record.
     *
     * Creates the record, or replaces its payload when updated_at_ms is equal to or later than the
     * stored one. An older write changes nothing and answers with the stored record. The payload is a
     * JSON object of at most 64 KB. Needs the Records add-on and the `records:write` scope.
     *
     * @param PutRecord $body
     * @param array{timeout?: float} $options
     *
     * @return Record
     */
    public function put(string $collection, string $id, array $body, array $options = []): array
    {
        /** @var Record $answer */
        $answer = $this->transport->request(new Operation(
            method: 'PUT',
            path: '/records/{collection}/{id}',
            pathParams: ['collection' => $collection, 'id' => $id],
            body: $body,
        ), $options);

        return $answer;
    }
}
