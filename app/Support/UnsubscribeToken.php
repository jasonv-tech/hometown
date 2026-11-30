<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The token in a campaign's unsubscribe link: "{customer_id}.{hmac}" in
 * base64url, the HMAC-SHA256 of the id with the app key. It unsubscribes that
 * customer and nobody else; changing the id breaks the signature.
 */
final class UnsubscribeToken
{
    public static function for(int $customerId): string
    {
        return rtrim(strtr(base64_encode($customerId.'.'.self::sign($customerId)), '+/', '-_'), '=');
    }

    /** The customer the token was made for, or null when it is not one of ours. */
    public static function customerId(string $token): ?int
    {
        $decoded = base64_decode(strtr($token, '-_', '+/'), true);
        if ($decoded === false || ! str_contains($decoded, '.')) {
            return null;
        }

        $parts = explode('.', $decoded, 2);
        $id = $parts[0];
        $signature = $parts[1] ?? '';
        if (! ctype_digit($id) || ! hash_equals(self::sign((int) $id), $signature)) {
            return null;
        }

        return (int) $id;
    }

    private static function sign(int $customerId): string
    {
        return hash_hmac('sha256', 'unsubscribe:'.$customerId, (string) config('app.key'));
    }
}
