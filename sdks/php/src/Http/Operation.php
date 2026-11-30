<?php

// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

declare(strict_types=1);

namespace Hometown\Estimator\Http;

/** How a generated resource method describes its call. */
final readonly class Operation
{
    /**
     * @param 'GET'|'POST'|'PUT'|'PATCH'|'DELETE' $method
     * @param array<string, string> $pathParams
     * @param array<string, string|int|null> $query
     * @param array<array-key, mixed>|null $body
     */
    public function __construct(
        public string $method,
        public string $path,
        public array $pathParams = [],
        public array $query = [],
        public ?array $body = null,
        public bool $idempotent = false,
    ) {}
}
