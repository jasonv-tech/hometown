<?php

// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

declare(strict_types=1);

namespace Hometown\Estimator\Http;

/** The client's settings, as Hometown received them. */
final readonly class Options
{
    public function __construct(
        public string $apiKey,
        public string $baseUrl,
        public int $maxRetries,
        public int $maxRetryWait,
        public float $timeout,
    ) {}
}
