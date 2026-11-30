<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicApi\V1;

use App\Actions\Platform\WebhookDispatcher;
use App\Enums\Platform\ApiEventType;
use App\Exceptions\PublicApi\Problem;
use App\Http\Controllers\PublicApi\V1\Concerns\StrictParams;
use App\Http\Resources\PublicApi\EventResource;
use App\Models\Platform\ApiEvent;
use App\Models\Platform\ApiWebhookEndpoint;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** /v1/events: what happened in the key's environment in the last 30 days, each delivery attempt, and a way to send one again. */
final readonly class EventController
{
    use StrictParams;

    public function __construct(private WebhookDispatcher $dispatcher) {}

    public function index(Request $request): JsonResponse
    {
        $this->onlyParams($request, ['limit', 'starting_after', 'type']);
        $query = $this->recent()->where('environment', $this->environment());
        if ($request->filled('type')) {
            $type = $request->string('type')->toString();
            if (ApiEventType::tryFrom($type) === null) {
                throw Problem::make('invalid_request', 'type is one of: '.implode(', ', ApiEventType::values()).'.', 'type');
            }

            $query->where('type', $type);
        }

        return $this->page($request, $query, $this->find(...), static fn (ApiEvent $e): array => EventResource::of($e));
    }

    public function show(string $id): JsonResponse
    {
        return new JsonResponse(EventResource::of($this->find($id), withDeliveries: true));
    }

    public function redeliver(Request $request, string $id): JsonResponse
    {
        $this->onlyParams($request, ['endpoint'], 'body');
        $event = ApiEvent::query()->where('public_id', $id)->where('environment', $this->environment())->first()
            ?? throw Problem::make('not_found', 'No event with this id. A test key reads test events and a live key reads live ones.', 'id');
        if ($event->occurred_at === null || $event->occurred_at->lt($this->cutoff())) {
            throw Problem::make('event_not_redeliverable', 'This event is older than '.config('platform.webhooks.events_retention_days').' days, so it cannot be sent again. Read the resource it was about with the API instead.', 'id');
        }

        $only = null;
        if ($request->filled('endpoint')) {
            $endpoint = ApiWebhookEndpoint::query()->where('public_id', $request->string('endpoint')->toString())->where('environment', $event->environment)->first()
                ?? throw Problem::make('not_found', 'No webhook endpoint with this id in this environment.', 'endpoint');
            $only = [$endpoint];
        }

        return new JsonResponse([...EventResource::of($event), 'deliveries_queued' => $this->dispatcher->dispatch($event, $only)], 202);
    }

    private function find(string $id): ApiEvent
    {
        return $this->recent()->where('public_id', $id)->where('environment', $this->environment())->first()
            ?? throw Problem::make('not_found', 'No event with this id in the last '.config('platform.webhooks.events_retention_days').' days. A test key reads test events and a live key reads live ones.', 'id');
    }

    /** @return Builder<ApiEvent> */
    private function recent(): Builder
    {
        return ApiEvent::query()->where('occurred_at', '>=', $this->cutoff());
    }

    private function cutoff(): Carbon
    {
        return now()->subDays((int) config('platform.webhooks.events_retention_days'));
    }
}
