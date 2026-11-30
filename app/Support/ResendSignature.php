<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Verifies the Svix signature Resend puts on its webhooks: an HMAC-SHA256 of "{svix-id}.{svix-timestamp}.{body}" with
 * the endpoint's secret (`whsec_` followed by the key in base64), sent base64-encoded in `svix-signature` as one or
 * more space-separated "v1,<signature>". More in docs/internal/audit/ResendSignature.md.
 *
 * @see https://docs.svix.com/receiving/verifying-payloads/how-manual
 */
final class ResendSignature
{
    private const int TOLERANCE_SECONDS = 300;

    public static function verify(string $id, string $timestamp, string $signatures, string $body, string $secret, ?int $now = null): bool
    {
        if ($id === '' || $signatures === '' || ! ctype_digit($timestamp)) {
            return false;
        }

        if (abs(($now ?? time()) - (int) $timestamp) > self::TOLERANCE_SECONDS) {
            return false;
        }

        $key = base64_decode(str_starts_with($secret, 'whsec_') ? substr($secret, 6) : $secret, true);
        if ($key === false || $key === '') {
            return false;
        }

        return self::signedBy($id, $timestamp, $body, $key, $signatures);
    }

    /**
     * Whether one of the versioned signatures matches the body.
     *
     * @param  non-empty-string  $id
     * @param  numeric-string  $timestamp
     * @param  non-empty-string  $key
     * @param  non-empty-string  $signatures
     */
    private static function signedBy(string $id, string $timestamp, string $body, string $key, string $signatures): bool
    {
        $expected = base64_encode(hash_hmac('sha256', "{$id}.{$timestamp}.{$body}", $key, true));

        foreach (explode(' ', $signatures) as $versioned) {
            $parts = explode(',', $versioned, 2);
            $version = $parts[0];
            $signature = $parts[1] ?? '';
            if ($version === 'v1' && hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }
}
