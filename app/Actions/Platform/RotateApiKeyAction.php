<?php

declare(strict_types=1);

namespace App\Actions\Platform;

use App\Enums\Platform\ApiEventType;
use App\Http\Resources\PublicApi\ApiKeyResource;
use App\Models\Platform\ApiKey;
use App\Services\Platform\ApiKeyService;

/** Rotates a key and sends api_key.rotated with the new key; the old one keeps working for up to a week. */
final readonly class RotateApiKeyAction
{
    public function __construct(private ApiKeyService $keys, private EventEmitter $events) {}

    /** @return array{0: ApiKey, 1: string} the new key and its secret, shown once */
    public function __invoke(ApiKey $old, ?int $actorId = null, ?string $ip = null): array
    {
        [$new, $secret] = $this->keys->rotate($old, $actorId, $ip);
        $tenant = $new->tenant;
        if ($tenant !== null) {
            $this->events->emit($tenant, $new->environment->value, ApiEventType::ApiKeyRotated, ApiKeyResource::of($new), $new->public_id, [
                'previous' => ['id' => $old->public_id, 'expires_at' => $old->refresh()->expires_at?->toIso8601String()],
            ]);
        }

        return [$new, $secret];
    }
}
