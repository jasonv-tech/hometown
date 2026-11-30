<?php

// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

declare(strict_types=1);

namespace Hometown\Estimator\Exception;

use RuntimeException;

/** The request never got an answer: the network failed or the timeout stopped it. */
final class ConnectionException extends RuntimeException {}
