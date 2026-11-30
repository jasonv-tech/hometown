<?php

declare(strict_types=1);

namespace App\Http\Resources\PublicApi;

use App\Models\Platform\ApiKey;

/** A key as events describe it: never its secret, only the prefix that identifies it. */
final class ApiKeyResource
{
    /** @return array<string, mixed> */
    public static function of(ApiKey $key): array
    {
        return [
            'id' => $key->public_id,
            'object' => 'api_key',
            'name' => $key->name,
            'environment' => $key->environment->value,
            'prefix' => $key->prefix,
            'scopes' => array_values((array) $key->scopes),
            'rotated_from' => $key->rotated_from_id === null ? null : ApiKey::query()->whereKey($key->rotated_from_id)->value('public_id'),
            'expires_at' => $key->expires_at?->toIso8601String(),
            'paused_at' => $key->paused_at?->toIso8601String(),
            'revoked_at' => $key->revoked_at?->toIso8601String(),
            'last_used_at' => $key->last_used_at?->toIso8601String(),
            'created_at' => $key->created_at?->toIso8601String(),
        ];
    }
}
