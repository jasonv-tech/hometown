<?php

// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

declare(strict_types=1);

namespace Hometown\Estimator\Exception;

use RuntimeException;

/** A webhook delivery failed the Hometown-Signature check. Answer it with a 400 and do not act on it. */
final class WebhookSignatureException extends RuntimeException {}
