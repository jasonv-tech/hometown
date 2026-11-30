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
 * Calls on reviews.
 *
 * @api
 *
 * @phpstan-import-type GoogleReviewList from Types
 */
final readonly class ReviewsResource
{
    public function __construct(private Transport $transport) {}

    /**
     * List Google reviews.
     *
     * The connected profile's reviews as Google gives them, attributed; empty with no connection.
     * Needs the `reviews:read` scope.
     *
     * @param  array{timeout?: float}  $options
     * @return GoogleReviewList
     */
    public function listGoogle(array $options = []): array
    {
        /** @var GoogleReviewList $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/reviews/google',
        ), $options);

        return $answer;
    }
}
