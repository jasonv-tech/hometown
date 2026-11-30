<?php

declare(strict_types=1);

namespace App\Services\Google;

use Google\Auth\AccessToken;
use Illuminate\Http\Request;
use Throwable;

/**
 * A Pub/Sub push is Google's when its bearer token is an ID token Google signed, for this endpoint, from the
 * configured service account, and the shared token in the URL matches.
 */
final class PubSubPushVerifier
{
    /** 'ok', or why the push is refused: 'unauthenticated' (401) or 'forbidden' (403). */
    public function check(Request $request): string
    {
        $token = trim((string) preg_replace('/^Bearer\s+/i', '', (string) $request->header('Authorization', '')));
        if ($token === '') {
            return 'unauthenticated';
        }

        try {
            $claims = (new AccessToken)->verify($token, ['audience' => $request->url()]);
        } catch (Throwable) {
            return 'unauthenticated';
        }

        $issuer = is_array($claims) ? ($claims['iss'] ?? null) : null;
        if (! is_array($claims) || ! in_array($issuer, ['accounts.google.com', 'https://accounts.google.com'], true)
            || ($claims['email'] ?? null) !== config('services.google.pubsub_service_account')) {
            return 'unauthenticated';
        }

        $shared = (string) config('services.google.pubsub_verify_token', '');

        return $shared !== '' && hash_equals($shared, $request->string('token', '')->toString()) ? 'ok' : 'forbidden';
    }
}
