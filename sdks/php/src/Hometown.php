<?php

// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

declare(strict_types=1);

namespace Hometown\Estimator;

use Hometown\Estimator\Http\Checks;
use Hometown\Estimator\Http\CurlSender;
use Hometown\Estimator\Http\Options;
use Hometown\Estimator\Http\Sender;
use Hometown\Estimator\Http\Transport;
use Hometown\Estimator\Resources\ResourceSet;

/**
 * The Hometown Estimate API client.
 *
 *     $hometown = new Hometown(getenv('HOMETOWN_API_KEY'));
 *     $estimate = $hometown->estimates->create(['input' => ['text' => 'Paint a 12 by 14 ft bedroom']]);
 *
 * @api
 */
final class Hometown extends ResourceSet
{
    /**
     * @param string $apiKey your secret key: hw_test_… for the sandbox and test data, hw_live_… for real estimates
     * @param string $baseUrl where the API lives: https, or http to localhost only
     * @param int $maxRetries how many times a 429 or 503 that carries Retry-After is retried
     * @param int $maxRetryWait a Retry-After longer than this many seconds is not waited for; the exception is thrown
     * @param float $timeout seconds each attempt may take, answer included; an estimate with photos can take a while
     * @param Sender|null $sender sends one request; leave it out to use ext-curl
     */
    public function __construct(
        string $apiKey,
        string $baseUrl = 'https://api.wfskills.com/v1',
        int $maxRetries = 2,
        int $maxRetryWait = 60,
        float $timeout = 120.0,
        ?Sender $sender = null,
    ) {
        Checks::limits($maxRetries, $maxRetryWait, $timeout);
        $options = new Options(Checks::apiKey($apiKey), Checks::baseUrl($baseUrl), $maxRetries, $maxRetryWait, $timeout);
        parent::__construct(new Transport($options, $sender ?? new CurlSender(), static function (int $seconds): void {
            sleep($seconds);
        }));
    }
}
