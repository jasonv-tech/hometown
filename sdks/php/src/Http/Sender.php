<?php

// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

declare(strict_types=1);

namespace Hometown\Estimator\Http;

use Hometown\Estimator\Exception\ConnectionException;

/** Sends one request. The client uses CurlSender; a test or a framework can pass its own. */
interface Sender
{
    /** @throws ConnectionException when no answer arrives */
    public function send(HttpRequest $request): HttpResponse;
}
