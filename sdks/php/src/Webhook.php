<?php

// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

declare(strict_types=1);

namespace Hometown\Estimator;

use Hometown\Estimator\Exception\WebhookSignatureException;
use InvalidArgumentException;
use JsonException;

/**
 * The receiver's side of Hometown-Signature.
 *
 * @api
 *
 * @phpstan-import-type Event from Types
 */
final class Webhook
{
    /**
     * Checks the Hometown-Signature header of a webhook delivery and returns the event.
     * Pass the body exactly as it arrived, before any JSON parsing, and the endpoint's secret.
     *
     * @param int $tolerance seconds a delivery stays valid after its timestamp
     * @param int|null $now the current time in Unix seconds; leave it out outside tests
     *
     * @return Event
     *
     * @throws InvalidArgumentException when the secret is empty
     * @throws WebhookSignatureException when no signature matches or the timestamp is outside the tolerance
     */
    public static function verify(string $payload, ?string $header, string $secret, int $tolerance = 300, ?int $now = null): array
    {
        if ($secret === '') {
            throw new InvalidArgumentException('$secret is empty. Pass the endpoint secret from the dashboard, hwsec_….');
        }

        [$timestamp, $signatures] = self::parse($header ?? '');
        if (abs(($now ?? time()) - $timestamp) > $tolerance) {
            throw new WebhookSignatureException("The delivery's timestamp is outside the tolerance. Check that your clock is right.");
        }

        $expected = hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);
        $matches = array_filter($signatures, static fn(string $signature): bool => hash_equals($expected, $signature));
        if ($matches === []) {
            throw new WebhookSignatureException('No signature matches. Check the secret and that the body was not changed.');
        }

        try {
            // Decoded twice: the first tells a JSON object from a JSON list, which become the same array.
            $object = is_object(json_decode($payload, false, 512, JSON_THROW_ON_ERROR));
            $event = $object ? json_decode($payload, true, 512, JSON_THROW_ON_ERROR) : null;
        } catch (JsonException $jsonException) {
            throw new WebhookSignatureException('The signed body is not JSON.', 0, $jsonException);
        }

        if (! is_array($event)) {
            throw new WebhookSignatureException('The signed body is not an event.');
        }

        /** @var Event $event */
        return $event;
    }

    /** @return array{int, non-empty-list<string>} */
    private static function parse(string $header): array
    {
        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $header) as $part) {
            $pair = explode('=', trim($part), 2);
            $name = $pair[0];
            $value = $pair[1] ?? '';
            if ($name === 't' && preg_match('/^[0-9]+$/', $value) === 1) {
                $timestamp = (int) $value;
            } elseif ($name === 'v1' && preg_match('/^[0-9a-f]+$/', $value) === 1) {
                $signatures[] = $value;
            }
        }

        if ($timestamp === null || $signatures === []) {
            throw new WebhookSignatureException('The Hometown-Signature header is missing or malformed.');
        }

        return [$timestamp, $signatures];
    }
}
