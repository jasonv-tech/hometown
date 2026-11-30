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
 * Calls on the balance.
 *
 * @api
 *
 * @phpstan-import-type Balance from Types
 */
final readonly class BalanceResource
{
    public function __construct(private Transport $transport) {}

    /**
     * Credits available, by lot.
     *
     * @param array{timeout?: float} $options
     *
     * @return Balance
     */
    public function retrieve(array $options = []): array
    {
        /** @var Balance $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/balance',
        ), $options);

        return $answer;
    }
}
