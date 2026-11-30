<?php

declare(strict_types=1);

namespace App\Actions\Platform;

use App\Mail\Platform\KeyPausedMail;
use App\Models\Platform\ApiKey;
use App\Services\Platform\ApiKeyService;
use Illuminate\Support\Facades\Mail;

/**
 * Stops a key without revoking it: calls get 403 api_key_paused until the owner resumes it. Pausing
 * a key that is already paused or revoked does nothing, so a burst of anomalies sends one email.
 */
final readonly class PauseApiKeyAction
{
    public function __construct(private ApiKeyService $keys) {}

    /** @param array<string, mixed> $details */
    public function __invoke(ApiKey $key, string $reason, array $details = [], ?int $actorId = null, bool $notify = true): bool
    {
        $paused = ApiKey::query()->whereKey($key->id)->whereNull('paused_at')->whereNull('revoked_at')->update(['paused_at' => now()]);
        if ($paused === 0) {
            return false;
        }

        $key->refresh();
        $this->keys->record($key, 'paused', $actorId, null, ['reason' => $reason] + $details);

        $owner = $key->tenant?->owner;
        if ($notify && $owner !== null && (string) $owner->email !== '') {
            Mail::to($owner->email)->queue(new KeyPausedMail($key, $reason));
        }

        return true;
    }
}
