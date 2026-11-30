<?php

declare(strict_types=1);

namespace App\Services\Auth;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Apple's signed tokens, for Sign in with Apple and Apple's server notices: signed by one of Apple's published keys,
 * issued by Apple, and meant for one of Hometown's apps. A token minted for any other Apple app is refused.
 */
final class AppleIdentity
{
    /** @return array<array-key, mixed>|null the claims, or null when the token is not good */
    public function verify(string $jwt): ?array
    {
        try {
            $keys = $this->keys();
            if ($keys === null) {
                Log::error('[AppleIdentity] Apple public keys unavailable');

                return null;
            }

            $claims = (array) JWT::decode($jwt, JWK::parseKeySet($keys));
            if (($claims['iss'] ?? '') !== 'https://appleid.apple.com') {
                Log::warning('[AppleIdentity] bad issuer', ['iss' => $claims['iss'] ?? null]);

                return null;
            }

            $allowed = Config::array('services.apple.client_ids', []);
            $audience = $claims['aud'] ?? '';
            if ($allowed !== [] && ! in_array($audience, $allowed, true)) {
                Log::warning('[AppleIdentity] audience mismatch', ['aud' => $audience, 'allowed' => $allowed]);

                return null;
            }

            return $claims;
        } catch (Throwable $throwable) {
            Log::error('[AppleIdentity] verification failed', ['error' => $throwable->getMessage(), 'token_length' => strlen($jwt)]);

            return null;
        }
    }

    /**
     * Apple's key set, read once an hour.
     *
     * @return array<array-key, mixed>|null
     */
    private function keys(): ?array
    {
        $keys = Cache::remember('apple_jwks', 3600, static function (): ?array {
            $response = Http::timeout(10)->get('https://appleid.apple.com/auth/keys');
            $keys = $response->successful() ? $response->json() : null;

            return is_array($keys) ? $keys : null;
        });

        return is_array($keys) && is_array($keys['keys'] ?? null) && $keys['keys'] !== [] ? $keys : null;
    }
}
