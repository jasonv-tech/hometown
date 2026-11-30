<?php

// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT
// Generated from the Hometown API contract 2026-10-05. Do not edit.

declare(strict_types=1);

namespace Hometown\Estimator\Resources;

use Hometown\Estimator\Http\Operation;
use Hometown\Estimator\Http\Transport;

/**
 * Calls on app.
 *
 * @api
 */
final readonly class AppResource
{
    public function __construct(private Transport $transport) {}

    /**
     * Disconnect the app.
     *
     * An app with an OAuth token ends its own access to the pro. The developer receives
     * app.uninstalled.
     *
     * @param  array{timeout?: float}  $options
     */
    public function disconnect(array $options = []): void
    {
        $this->transport->request(new Operation(
            method: 'POST',
            path: '/app/disconnect',
        ), $options);
    }
}
