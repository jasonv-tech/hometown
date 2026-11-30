<?php

declare(strict_types=1);

namespace App\Actions\Platform;

use App\Enums\Platform\ApiEventType;
use App\Models\Platform\ApiEvent;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\ApiWebhookEndpoint;

/**
 * Records an event for a tenant and hands it to the endpoints that listen. The body is fixed here, in the
 * tenant's API version; deliveries are queued after the surrounding transaction commits, so a receiver
 * never hears of a row that was rolled back.
 */
final readonly class EventEmitter
{
    public function __construct(private WebhookDispatcher $dispatcher) {}

    /**
     * @param  array<string, mixed>  $object  the resource the event is about, as the API returns it
     * @param  array<string, mixed>  $extra  members of data beside object
     * @param  list<ApiWebhookEndpoint>|null  $only  deliver to these endpoints alone, as a test event is
     */
    public function emit(ApiTenant $tenant, string $environment, ApiEventType $type, array $object, ?string $subjectId = null, array $extra = [], ?array $only = null): ApiEvent
    {
        $event = ApiEvent::query()->withoutGlobalScopes()->create([
            'api_tenant_id' => $tenant->id,
            'environment' => $environment,
            'type' => $type->value,
            'api_version' => $tenant->api_version?->format('Y-m-d') ?? config('platform.current_version'),
            'subject_id' => $subjectId,
            'payload' => ['data' => ['object' => $object, ...$extra]],
            'occurred_at' => now(),
        ]);

        $this->dispatcher->dispatch($event, $only);

        return $event;
    }
}
