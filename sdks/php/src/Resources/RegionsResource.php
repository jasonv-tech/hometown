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
 * Calls on regions.
 *
 * @api
 *
 * @phpstan-import-type RegionList from Types
 */
final readonly class RegionsResource
{
    public function __construct(private Transport $transport) {}

    /**
     * Regions, their currency, language and time zone.
     *
     * @param array{timeout?: float} $options
     *
     * @return RegionList
     */
    public function list(array $options = []): array
    {
        /** @var RegionList $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/regions',
        ), $options);

        return $answer;
    }
}
