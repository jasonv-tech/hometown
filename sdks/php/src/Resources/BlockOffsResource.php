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
 * Calls on block offs.
 *
 * @api
 *
 * @phpstan-import-type BlockOff from Types
 * @phpstan-import-type WriteBlockOff from Types
 */
final readonly class BlockOffsResource
{
    public function __construct(private Transport $transport) {}

    /**
     * Block time.
     *
     * A time no one can book. Needs the `schedule:write` scope.
     *
     * @param  WriteBlockOff  $body
     * @param  array{timeout?: float}  $options
     * @return BlockOff
     */
    public function create(array $body, array $options = []): array
    {
        /** @var BlockOff $answer */
        $answer = $this->transport->request(new Operation(
            method: 'POST',
            path: '/block-offs',
            body: $body,
        ), $options);

        return $answer;
    }

    /**
     * Remove a block-off.
     *
     * Frees the time. Needs the `schedule:write` scope.
     *
     * @param  array{timeout?: float}  $options
     */
    public function delete(string $id, array $options = []): void
    {
        $this->transport->request(new Operation(
            method: 'DELETE',
            path: '/block-offs/{id}',
            pathParams: ['id' => $id],
        ), $options);
    }

    /**
     * List block-offs.
     *
     * Times the pro blocked. Needs the `schedule:read` scope.
     *
     * @param  array{timeout?: float}  $options
     */
    public function list(array $options = []): void
    {
        $this->transport->request(new Operation(
            method: 'GET',
            path: '/block-offs',
        ), $options);
    }
}
