<?php

// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

declare(strict_types=1);

namespace Hometown\Estimator\Http;

/** One HTTP request, ready to send. */
final readonly class HttpRequest
{
    /**
     * @param non-empty-string $method
     * @param non-empty-string $url
     * @param array<string, string> $headers
     */
    public function __construct(
        public string $method,
        public string $url,
        public array $headers,
        public ?string $body,
        public float $timeout,
    ) {}
}
