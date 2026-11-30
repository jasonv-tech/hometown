<?php

declare(strict_types=1);

namespace App\Http\Resources\PublicApi;

use App\Models\Platform\ApiEvent;
use App\Models\Platform\ApiWebhookDelivery;

/** An event as GET /v1/events returns it: the body receivers got, and on its own page each delivery attempt. */
final class EventResource
{
    /** @return array<string, mixed> */
    public static function of(ApiEvent $event, bool $withDeliveries = false): array
    {
        if (! $withDeliveries) {
            return $event->body();
        }

        return [
            ...$event->body(),
            'deliveries' => $event->deliveries()->with('endpoint:id,public_id')->orderBy('id')->get()->map(static fn (ApiWebhookDelivery $d): array => [
                'endpoint' => $d->endpoint?->public_id,
                'attempt' => $d->attempt,
                'status_code' => $d->status_code,
                'error' => $d->error,
                'duration_ms' => $d->duration_ms,
                'delivered_at' => $d->delivered_at?->toIso8601String(),
                'next_attempt_at' => $d->next_attempt_at?->toIso8601String(),
                'created_at' => $d->created_at?->toIso8601String(),
            ])->values()->all(),
        ];
    }
}
