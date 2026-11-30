<?php

declare(strict_types=1);

namespace App\Actions\Platform;

use App\Models\Platform\ApiKey;
use App\Services\Platform\ApiKeyService;

/** The owner takes a paused key back into use; the route has already asked for the password. */
final readonly class ResumeApiKeyAction
{
    public function __construct(private ApiKeyService $keys) {}

    public function __invoke(ApiKey $key, int $actorId, ?string $ip): bool
    {
        $resumed = ApiKey::query()->whereKey($key->id)->whereNotNull('paused_at')->whereNull('revoked_at')->update(['paused_at' => null]);
        if ($resumed === 0) {
            return false;
        }

        $key->refresh();
        $this->keys->record($key, 'resumed', $actorId, $ip);

        return true;
    }
}
