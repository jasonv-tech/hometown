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
 * Calls on profile.
 *
 * @api
 *
 * @phpstan-import-type Profile from Types
 * @phpstan-import-type WriteProfile from Types
 */
final readonly class ProfileResource
{
    public function __construct(private Transport $transport) {}

    /**
     * Get the profile.
     *
     * The pro's public profile. Needs the `social:read` scope.
     *
     * @param  array{timeout?: float}  $options
     * @return Profile
     */
    public function retrieve(array $options = []): array
    {
        /** @var Profile $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/profile',
        ), $options);

        return $answer;
    }

    /**
     * Update the profile.
     *
     * Changes the fields sent. Needs the `social:write` scope.
     *
     * @param  WriteProfile  $body
     * @param  array{timeout?: float}  $options
     * @return Profile
     */
    public function update(array $body, array $options = []): array
    {
        /** @var Profile $answer */
        $answer = $this->transport->request(new Operation(
            method: 'PATCH',
            path: '/profile',
            body: $body,
        ), $options);

        return $answer;
    }
}
