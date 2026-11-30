<?php

declare(strict_types=1);

namespace App\Http\Middleware\PublicApi\Concerns;

use App\Exceptions\PublicApi\Problem;
use App\Models\Platform\ApiKey;
use App\Services\Platform\ApiKeyService;
use App\Support\Typed;
use Illuminate\Http\Request;

/** Reads the key a call sends in its Authorization header. */
trait ReadsTheApiKey
{
    /** The key in the Authorization header, refused when missing, unknown, revoked, expired or paused. */
    private function keyOf(Request $request): ApiKey
    {
        $realm = ['WWW-Authenticate' => 'Bearer realm="'.config()->string('platform.host').'"'];
        $header = Typed::string($request->header('Authorization', ''));
        if (! str_starts_with($header, 'Bearer ') || trim(substr($header, 7)) === '') {
            throw Problem::make('api_key_missing', 'Send your key in the Authorization header: Bearer hw_live_…', headers: $realm);
        }

        $key = resolve(ApiKeyService::class)->find(trim(substr($header, 7)));
        if (! $key instanceof ApiKey) {
            throw Problem::make('api_key_invalid', 'This key is not valid. Copy it again from the dashboard, or create a new one.', headers: $realm);
        }

        if ($key->revoked_at !== null) {
            throw Problem::make('api_key_revoked', 'This key was revoked. Use another key or create a new one.', headers: $realm);
        }

        if ($key->expires_at !== null && $key->expires_at->isPast()) {
            throw Problem::make('api_key_expired', 'This key expired. Use the key that replaced it.', headers: $realm);
        }

        if ($key->paused_at !== null) {
            throw Problem::make('api_key_paused', 'This key is paused because its activity looked unusual. Resume it in the dashboard.');
        }

        return $key;
    }

    /** When and from where the key was last used, written at most once a minute. */
    private static function noteTheUse(ApiKey $key, Request $request): void
    {
        if ($key->last_used_at === null || $key->last_used_at->lt(now()->subMinute())) {
            $key->forceFill(['last_used_at' => now(), 'last_used_ip' => $request->ip()])->saveQuietly();
        }
    }
}
