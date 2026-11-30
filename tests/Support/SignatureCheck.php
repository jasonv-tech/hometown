<?php

declare(strict_types=1);

namespace Tests\Support;

/** The receiver's side of Hometown-Signature, as the webhooks guide does it, with the clock given. */
final class SignatureCheck
{
    public static function verify(string $body, string $header, string $secret, int $now, int $tolerance = 300): bool
    {
        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $header) as $part) {
            $pair = explode('=', trim($part), 2);
            $name = $pair[0];
            $value = $pair[1] ?? '';
            if ($name === 't' && ctype_digit($value)) {
                $timestamp = (int) $value;
            } elseif ($name === 'v1' && $value !== '') {
                $signatures[] = $value;
            }
        }

        if ($timestamp === null || abs($now - $timestamp) > $tolerance) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$body, $secret);

        return array_any($signatures, static fn (string $signature): bool => hash_equals($expected, $signature));
    }
}
