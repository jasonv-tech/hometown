<?php

// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

declare(strict_types=1);

namespace Hometown\Estimator\Exception;

use Hometown\Estimator\Types;
use RuntimeException;

/**
 * The API answered with an error.
 *
 * Every code of the catalog has its own subclass, such as InsufficientCreditsException. A code this
 * version does not know arrives as a plain HometownException with $errorCode set; handle it by $status.
 *
 * @phpstan-import-type FieldError from Types
 */
class HometownException extends RuntimeException
{
    /** HTTP status of the answer. */
    public readonly int $status;

    /** The catalog code, such as insufficient_credits. Null when the body was not a problem document. */
    public readonly ?string $errorCode;

    public readonly string $title;

    public readonly string $detail;

    /** Link to the page that explains the code. */
    public readonly ?string $type;

    /** The request field at fault, when there is one. */
    public readonly ?string $param;

    /** @var list<FieldError> One entry per field on validation_failed; empty otherwise. */
    public readonly array $errors;

    /** Quote it when you write to support. */
    public readonly ?string $requestId;

    /** Seconds the API asked you to wait, from Retry-After. */
    public readonly ?int $retryAfter;

    final public function __construct(ErrorDetails $details)
    {
        parent::__construct($details->detail === '' ? $details->title : "{$details->title}: {$details->detail}", $details->status);
        $this->status = $details->status;
        $this->errorCode = $details->code;
        $this->title = $details->title;
        $this->detail = $details->detail;
        $this->type = $details->type;
        $this->param = $details->param;
        $this->errors = $details->errors;
        $this->requestId = $details->requestId;
        $this->retryAfter = $details->retryAfter;
    }
}
