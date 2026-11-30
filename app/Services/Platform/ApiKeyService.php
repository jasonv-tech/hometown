<?php

declare(strict_types=1);

namespace App\Services\Platform;

use App\Enums\Platform\ApiKeyEnvironment;
use App\Models\Platform\ApiKey;
use App\Models\Platform\ApiKeyEvent;
use App\Models\Platform\ApiTenant;
use App\Support\Typed;
use Illuminate\Support\Facades\DB;

/**
 * Keys look like hw_live_ + 32 base62 characters + a 6-character checksum. A key
 * whose checksum does not add up is refused without touching the database; a
 * real one is found by the sha256 of the whole secret, the only thing kept.
 */
final class ApiKeyService
{
    /** A rotated key keeps working this long beside its replacement. */
    public const int ROTATION_GRACE_DAYS = 7;

    private const string ALPHABET = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';

    /**
     * @param  list<string>  $scopes
     * @param  list<string>|null  $cidrs
     * @return array{0: ApiKey, 1: string} the key and its secret, shown once
     */
    public function issue(ApiTenant $tenant, ApiKeyEnvironment $environment, string $name, array $scopes, ?array $cidrs = null, ?int $actorId = null, ?ApiKey $rotatedFrom = null, ?string $ip = null): array
    {
        $body = $this->random(32);
        $secret = 'hw_'.$environment->value.'_'.$body.$this->checksum($body);

        $key = DB::transaction(function () use ($tenant, $environment, $name, $scopes, $cidrs, $actorId, $rotatedFrom, $secret, $ip): ApiKey {
            $key = ApiKey::create([
                'api_tenant_id' => $tenant->id,
                'name' => $name,
                'environment' => $environment,
                'prefix' => substr($secret, 0, 12),
                'key_hash' => hash('sha256', $secret),
                'scopes' => array_values($scopes),
                'allowed_cidrs' => $cidrs !== null && $cidrs !== [] ? $cidrs : null,
                'rotated_from_id' => $rotatedFrom?->id,
                'created_by_user_id' => $actorId,
            ]);
            $this->record($key, $rotatedFrom instanceof ApiKey ? 'rotated' : 'created', $actorId, $ip, ['scopes' => $scopes, 'cidrs' => $cidrs]);
            // The first key fixes the tenant's version: later changes to the API never move it.
            if ($tenant->api_version === null) {
                $tenant->forceFill(['api_version' => config('platform.current_version')])->save();
            }

            return $key;
        });

        return [$key, $secret];
    }

    /** @return array{0: ApiKey, 1: string} */
    public function rotate(ApiKey $old, ?int $actorId = null, ?string $ip = null): array
    {
        $issued = $this->issue($old->tenant()->firstOrFail(), $old->environment, $old->name, array_values(array_map(Typed::string(...), (array) $old->scopes)), $old->allowed_cidrs === null ? null : array_values(array_map(Typed::string(...), $old->allowed_cidrs)), $actorId, $old, $ip);
        // The old key gets a week at most: rotating never gives an expired key more time.
        $grace = now()->addDays(self::ROTATION_GRACE_DAYS);
        if ($old->expires_at === null || $old->expires_at->gt($grace)) {
            $old->forceFill(['expires_at' => $grace])->save();
        }

        return $issued;
    }

    public function revoke(ApiKey $key, ?int $actorId = null, ?string $ip = null): void
    {
        // The address a key was last used from goes with it (riel 03 11).
        $key->forceFill(['revoked_at' => now(), 'last_used_ip' => null])->save();
        $this->record($key, 'revoked', $actorId, $ip);
    }

    /** The key a secret belongs to, or null; a secret with a wrong checksum is never looked up. */
    public function find(string $secret): ?ApiKey
    {
        if (! $this->wellFormed($secret)) {
            return null;
        }

        $hash = hash('sha256', $secret);
        $key = ApiKey::query()->where('key_hash', $hash)->first();

        return ($key !== null) && hash_equals($key->key_hash, $hash) ? $key : null;
    }

    public function wellFormed(string $secret): bool
    {
        if (preg_match('/^hw_(live|test)_([0-9A-Za-z]{32})([0-9A-Za-z]{6})$/', $secret, $m) !== 1) {
            return false;
        }

        return hash_equals($this->checksum($m[2]), $m[3]);
    }

    /** @param array<string, mixed>|null $details */
    public function record(ApiKey $key, string $event, ?int $actorId = null, ?string $ip = null, ?array $details = null): void
    {
        ApiKeyEvent::create(['api_key_id' => $key->id, 'event' => $event, 'actor_user_id' => $actorId, 'ip' => $ip, 'details' => $details]);
    }

    private function checksum(string $body): string
    {
        return str_pad($this->base62(crc32($body)), 6, '0', STR_PAD_LEFT);
    }

    private function random(int $length): string
    {
        $out = '';
        while (strlen($out) < $length) {
            $byte = ord(random_bytes(1));
            // 248 = 4 x 62: bytes above it would bias the first characters.
            if ($byte < 248) {
                $out .= self::ALPHABET[$byte % 62];
            }
        }

        return $out;
    }

    private function base62(int $number): string
    {
        $out = '';
        do {
            $out = self::ALPHABET[$number % 62].$out;
            $number = intdiv($number, 62);
        } while ($number > 0);

        return $out;
    }
}
