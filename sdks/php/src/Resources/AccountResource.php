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
 * Calls on the account.
 *
 * @api
 *
 * @phpstan-import-type Account from Types
 */
final readonly class AccountResource
{
    public function __construct(private Transport $transport) {}

    /**
     * The account and key making the call.
     *
     * @param array{timeout?: float} $options
     *
     * @return Account
     */
    public function retrieve(array $options = []): array
    {
        /** @var Account $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/me',
        ), $options);

        return $answer;
    }
}
