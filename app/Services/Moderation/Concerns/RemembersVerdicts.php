<?php

declare(strict_types=1);

namespace App\Services\Moderation\Concerns;

use App\Models\Moderation\ModerationEvent;
use App\Services\Moderation\ModerationResult;
use App\Support\Typed;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** Each verdict kept as an event, and read back for the same text or image instead of asking again. */
trait RemembersVerdicts
{
    /** @param array<string, mixed> $payload */
    public function writeEvent(array $payload): ModerationEvent
    {
        $content = $payload['content'] ?? null;
        unset($payload['content']);

        if ($content instanceof Model) {
            $payload['content_type'] = $content->getMorphClass();
            $payload['content_id'] = $content->getKey();
        }

        return ModerationEvent::create($payload);
    }

    protected function imageHash(string $path, string $disk): ?string
    {
        try {
            $storage = Storage::disk($disk);
            if (! $storage->exists($path)) {
                return null;
            }

            return hash('sha256', $storage->path($path).':'.$storage->lastModified($path));
        } catch (Throwable) {
            return null;
        }
    }

    protected function cacheLookup(string $hash): ?ModerationEvent
    {
        $ttl = (int) config('moderation.cache_ttl_days', 30);

        $event = ModerationEvent::query()
            ->where('request_hash', $hash)
            ->where('created_at', '>=', Date::now()->subDays($ttl))
            ->whereIn('action', [
                ModerationEvent::ACTION_APPROVED,
                ModerationEvent::ACTION_REJECTED,
            ])
            ->latest('id')
            ->first();

        // A decision reached while the provider was not answering is not a
        // verdict to reuse: the content is judged again.
        return $event !== null && in_array('provider_unavailable', (array) $event->flags, true) ? null : $event;
    }

    protected function fromEvent(ModerationEvent $event): ModerationResult
    {
        return new ModerationResult(
            action: $event->action,
            severity: $event->severity,
            classifications: (array) $event->classifications,
            flags: (array) $event->flags,
            eventId: $event->id,
            reason: Typed::filled(((array) $event->flags)[0] ?? null),
        );
    }
}
