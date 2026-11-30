<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Support\Typed;
use Google\Client as GoogleClient;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Google's ID tokens from the app's sign-in. A token may be signed for the web, iOS or Android client, so each allowed
 * audience is tried, and a throw on one (a malformed token: "Wrong number of segments") does not abandon the rest. More
 * in docs/internal/audit/GoogleIdentity.md.
 */
final class GoogleIdentity
{
    /** @return array<array-key, mixed>|null the claims, or null when no audience accepts the token */
    public function verify(string $idToken): ?array
    {
        $audiences = $this->audiences();
        if ($audiences === []) {
            throw new RuntimeException('Missing GOOGLE_CLIENT_ID / GOOGLE_ALLOWED_AUDIENCES');
        }

        $failure = null;
        foreach ($audiences as $audience) {
            try {
                $claims = new GoogleClient(['client_id' => $audience])->verifyIdToken($idToken);
                if (is_array($claims)) {
                    return $claims;
                }
            } catch (Throwable $throwable) {
                $failure = $throwable->getMessage();
            }
        }

        Log::warning('GoogleAuth: token rejected', ['reason' => $failure ?? 'no audience matched', 'audiences' => count($audiences)]);

        return null;
    }

    /**
     * The client ids a token may be for. config/services.php falls back to GOOGLE_CLIENT_ID: reading env() here was
     * dead once production cached its config.
     *
     * @return list<string>
     */
    private function audiences(): array
    {
        $audiences = array_values(array_filter(array_map(Typed::filled(...), Config::array('services.google.allowed_audiences', [])), is_string(...)));
        $fallback = Typed::filled(config('services.google.client_id'));

        return $audiences !== [] ? $audiences : ($fallback !== null ? [$fallback] : []);
    }
}
