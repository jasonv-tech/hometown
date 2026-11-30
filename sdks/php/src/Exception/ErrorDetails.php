<?php

// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

declare(strict_types=1);

namespace Hometown\Estimator\Exception;

use Hometown\Estimator\Types;

/**
 * What the client knows about a failed answer when it throws.
 *
 * @phpstan-import-type FieldError from Types
 */
final readonly class ErrorDetails
{
    /** @param list<FieldError> $errors */
    public function __construct(
        public int $status,
        public ?string $code,
        public string $title,
        public string $detail,
        public ?string $type,
        public ?string $param,
        public array $errors,
        public ?string $requestId,
        public ?int $retryAfter,
    ) {}
}
