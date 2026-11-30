<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The token in the "stop these emails" link of the news Hometown sends its pros: "{user_id}.{hmac}" in base64url,
 * signed with the app key. It stops that account's news and nobody else's; changing the id breaks the signature.
 */
final class NewsStopToken
{
    public static function for(int $userId): string
    {
        return rtrim(strtr(base64_encode($userId.'.'.self::sign($userId)), '+/', '-_'), '=');
    }

    /** The account the token was made for, or null when it is not one of ours. */
    public static function userId(string $token): ?int
    {
        $decoded = base64_decode(strtr($token, '-_', '+/'), true);
        if ($decoded === false || ! str_contains($decoded, '.')) {
            return null;
        }

        [$id, $signature] = explode('.', $decoded, 2);

        return ctype_digit($id) && hash_equals(self::sign((int) $id), $signature) ? (int) $id : null;
    }

    private static function sign(int $userId): string
    {
        return hash_hmac('sha256', 'news-stop:'.$userId, (string) config('app.key'));
    }
}
