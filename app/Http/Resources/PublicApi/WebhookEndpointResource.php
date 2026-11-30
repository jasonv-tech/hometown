<?php

declare(strict_types=1);

namespace App\Http\Resources\PublicApi;

use App\Models\Platform\ApiWebhookEndpoint;

/** An endpoint as the API returns it. The secret appears only in the answer that creates or rotates it. */
final class WebhookEndpointResource
{
    /** @return array<string, mixed> */
    public static function of(ApiWebhookEndpoint $endpoint, ?string $secret = null): array
    {
        return [
            'id' => $endpoint->public_id,
            'object' => 'webhook_endpoint',
            'url' => $endpoint->url,
            'description' => $endpoint->description,
            'events' => array_values((array) $endpoint->events),
            'status' => $endpoint->status,
            'disabled_reason' => $endpoint->disabled_reason,
            'environment' => $endpoint->environment,
            'api_version' => $endpoint->api_version?->format('Y-m-d'),
            ...($secret === null ? [] : ['secret' => $secret]),
            'created_at' => $endpoint->created_at?->toIso8601String(),
        ];
    }
}
