<?php

declare(strict_types=1);

namespace App\Actions\Platform;

use App\Enums\Platform\ApiEventType;
use App\Jobs\Platform\DeliverWebhookJob;
use App\Models\Platform\ApiEvent;
use App\Models\Platform\ApiWebhookEndpoint;

/**
 * Queues one delivery of an event per active endpoint of its tenant and environment that listens to its type.
 * A test event goes to the one endpoint it tests, active or not, so a fix can be checked before enabling it.
 */
final class WebhookDispatcher
{
    /**
     * @param  list<ApiWebhookEndpoint>|null  $only  these endpoints instead: a test event, or a redelivery to chosen endpoints
     * @return int how many deliveries were queued
     */
    public function dispatch(ApiEvent $event, ?array $only = null): int
    {
        $endpoints = $only ?? ApiWebhookEndpoint::query()->withoutGlobalScopes()
            ->where('api_tenant_id', $event->api_tenant_id)->where('environment', $event->environment)
            ->where('status', ApiWebhookEndpoint::ACTIVE)->orderBy('id')->get()
            ->filter(static fn (ApiWebhookEndpoint $endpoint): bool => $endpoint->listensTo($event->type))->values()->all();

        $queued = 0;
        foreach ($endpoints as $endpoint) {
            $test = $event->type === ApiEventType::WebhookTest->value;
            if (($test || $endpoint->isActive()) && $endpoint->api_tenant_id === $event->api_tenant_id && $endpoint->environment === $event->environment) {
                dispatch(new DeliverWebhookJob($event->id, $endpoint->id, 1))->afterCommit();
                $queued++;
            }
        }

        return $queued;
    }
}
