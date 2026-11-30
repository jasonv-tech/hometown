<?php

// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

declare(strict_types=1);

namespace Hometown\Estimator\Http;

use InvalidArgumentException;

/** Checks on what the caller passes, before anything is sent. */
final class Checks
{
    private const LOOPBACK = ['localhost', '127.0.0.1', '[::1]', '::1'];

    /** A secret key without spaces, line breaks or control characters. */
    public static function apiKey(string $apiKey): string
    {
        if (preg_match('/^[\x21-\x7e]+$/', $apiKey) !== 1) {
            throw new InvalidArgumentException('$apiKey is empty or has spaces. Pass the secret key from the dashboard, hw_test_… or hw_live_….');
        }

        return $apiKey;
    }

    /** An https URL, or http to this machine only, with no credentials, query or fragment. */
    public static function baseUrl(string $baseUrl): string
    {
        $parts = parse_url($baseUrl);
        if (! is_array($parts)) {
            $parts = [];
        }

        $scheme = strtolower($parts['scheme'] ?? '');
        $host = $parts['host'] ?? '';
        $plain = array_diff_key($parts, array_flip(['scheme', 'host', 'port', 'path'])) === [];
        $allowed = $scheme === 'https' || ($scheme === 'http' && in_array($host, self::LOOPBACK, true));
        if ($host === '' || ! $plain || ! $allowed) {
            throw new InvalidArgumentException("\$baseUrl must be an https URL (http only for localhost), not {$baseUrl}.");
        }

        return rtrim($baseUrl, '/');
    }

    public static function limits(int $maxRetries, int $maxRetryWait, float $timeout): void
    {
        if ($maxRetries < 0 || $maxRetryWait < 0) {
            throw new InvalidArgumentException('$maxRetries and $maxRetryWait must be 0 or more.');
        }

        self::timeout($timeout);
    }

    /** A timeout of at least a millisecond: curl reads 0 as no limit at all. */
    public static function timeout(float $timeout): float
    {
        if ($timeout < 0.001) {
            throw new InvalidArgumentException('timeout must be at least 0.001 seconds.');
        }

        return $timeout;
    }

    /** A path value that stays in its own segment: "." and ".." would reach another endpoint. */
    public static function pathValue(string $name, string $value): string
    {
        if (in_array($value, ['', '.', '..'], true)) {
            throw new InvalidArgumentException("{$name} is required and cannot be \"\", \".\" or \"..\".");
        }

        return $value;
    }

    /** An Idempotency-Key the API accepts: 1 to 64 printable characters. */
    public static function idempotencyKey(?string $key): ?string
    {
        if ($key !== null && preg_match('/^[\x20-\x7e]{1,64}$/', $key) !== 1) {
            throw new InvalidArgumentException('idempotency_key must be 1 to 64 printable characters.');
        }

        return $key;
    }
}
