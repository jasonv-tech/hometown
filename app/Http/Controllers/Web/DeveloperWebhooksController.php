<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Actions\Platform\ManageWebhookEndpoints;
use App\Actions\Platform\WebhookDispatcher;
use App\Enums\Platform\ApiEventType;
use App\Exceptions\PublicApi\Problem;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Developer\Concerns\ServesTheTenantOwner;
use App\Http\Resources\PublicApi\EventResource;
use App\Http\Resources\PublicApi\WebhookEndpointResource;
use App\Models\Platform\ApiEvent;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\ApiWebhookDelivery;
use App\Models\Platform\ApiWebhookEndpoint;
use App\Support\ValidInput;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The webhooks page of the developer portal: endpoints of both environments, the events of the last 30
 * days with each attempt, and the same actions as /v1/webhook_endpoints. Every write asks for the password.
 */
final class DeveloperWebhooksController extends Controller
{
    use ServesTheTenantOwner;

    private const int RECENT_EVENTS = 50;

    public function __construct(private readonly ManageWebhookEndpoints $endpoints) {}

    public function show(): View
    {
        $tenant = $this->tenant();

        return $this->page('developer-webhooks', 'Webhooks', [
            'tenant' => $tenant instanceof ApiTenant ? ['id' => $tenant->public_id, 'name' => $tenant->name, 'status' => $tenant->status->value] : null,
            'endpoints' => $tenant instanceof ApiTenant ? $this->endpointsOf($tenant) : [],
            'events' => $tenant instanceof ApiTenant ? $this->recentEvents($tenant) : [],
            'eventTypes' => ApiEventType::subscribable(),
            'egressIp' => (string) config('platform.webhooks.egress_ip'),
            'maxEndpoints' => (int) config('platform.webhooks.max_endpoints'),
            'supportEmail' => config()->string('mail.support_address'),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $tenant = $this->tenant() ?? abort(404);
        Validator::validate($request->all(), [
            'environment' => ['required', 'in:live,test'],
            ...$this->rules(creating: true),
        ]);
        $environment = $request->string('environment')->toString();
        $url = $request->string('url')->toString();
        $description = $request->filled('description') ? $request->string('description')->toString() : null;
        $events = array_values(array_filter($request->array('events'), is_string(...)));

        return $this->problems(function () use ($tenant, $environment, $url, $description, $events): JsonResponse {
            [$endpoint, $secret] = $this->endpoints->create($tenant, $environment, $url, $description, $events);

            return response()->json(['endpoint' => $this->row($endpoint), 'secret' => $secret], 201, ['Cache-Control' => 'no-store']);
        });
    }

    public function update(Request $request, string $endpoint): JsonResponse
    {
        $mine = $this->mine($endpoint);
        /** @var array{url?: string, description?: string|null, events?: list<string>, status?: string} $data */
        $data = ValidInput::of($request->all(), [...$this->rules(creating: false), 'status' => ['sometimes', 'in:active,disabled']]);

        return $this->problems(fn (): JsonResponse => response()->json(['endpoint' => $this->row($this->endpoints->update($mine, $data))]));
    }

    public function destroy(string $endpoint): JsonResponse
    {
        $this->endpoints->delete($this->mine($endpoint));

        return response()->json(['deleted' => true]);
    }

    public function rotate(string $endpoint): JsonResponse
    {
        $mine = $this->mine($endpoint);
        $secret = $this->endpoints->rotate($mine);

        return response()->json(['endpoint' => $this->row($mine), 'secret' => $secret], 200, ['Cache-Control' => 'no-store']);
    }

    public function test(string $endpoint): JsonResponse
    {
        return response()->json(['event' => $this->eventRow($this->endpoints->test($this->mine($endpoint)))], 202);
    }

    public function event(string $event): JsonResponse
    {
        return response()->json(['event' => EventResource::of($this->mineEvent($event), withDeliveries: true)]);
    }

    public function redeliver(string $event, WebhookDispatcher $dispatcher): JsonResponse
    {
        $mine = $this->mineEvent($event);
        $queued = $dispatcher->dispatch($mine);

        return response()->json(['queued' => $queued, 'event' => $this->eventRow($mine->refresh())], 202);
    }

    /** @return array<string, list<mixed>> */
    private function rules(bool $creating): array
    {
        $present = $creating ? 'required' : 'sometimes';

        return [
            'url' => [$present, 'string', 'max:2048'],
            'description' => ['nullable', 'string', 'max:120'],
            'events' => [$present, 'array', 'min:1'],
            'events.*' => ['string', 'distinct', Rule::in(ApiEventType::subscribable())],
        ];
    }

    /**
     * A Problem from the shared action, as the portal's forms read errors: the message under its field.
     *
     * @param  Closure(): JsonResponse  $action
     */
    private function problems(Closure $action): JsonResponse
    {
        try {
            return $action();
        } catch (Problem $problem) {
            return response()->json(['message' => $problem->getMessage(), 'errors' => [$problem->param ?? 'url' => [$problem->getMessage()]]], $problem->status);
        }
    }

    private function mine(string $publicId): ApiWebhookEndpoint
    {
        $tenant = $this->tenant() ?? abort(404);

        return ApiWebhookEndpoint::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->where('public_id', $publicId)->first() ?? abort(404);
    }

    private function mineEvent(string $publicId): ApiEvent
    {
        $tenant = $this->tenant() ?? abort(404);

        return ApiEvent::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->where('public_id', $publicId)
            ->where('occurred_at', '>=', now()->subDays((int) config('platform.webhooks.events_retention_days')))->first() ?? abort(404);
    }

    /** @return list<array<string, mixed>> */
    private function endpointsOf(ApiTenant $tenant): array
    {
        return array_values(ApiWebhookEndpoint::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->orderByDesc('id')->get()
            ->map(fn (ApiWebhookEndpoint $e): array => $this->row($e))->all());
    }

    /** @return list<array<string, mixed>> */
    private function recentEvents(ApiTenant $tenant): array
    {
        return array_values(ApiEvent::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)
            ->where('occurred_at', '>=', now()->subDays((int) config('platform.webhooks.events_retention_days')))
            ->with(['deliveries:id,api_event_id,endpoint_id,status_code,delivered_at,next_attempt_at', 'deliveries.endpoint:id,status'])->orderByDesc('id')->limit(self::RECENT_EVENTS)->get()
            ->map(fn (ApiEvent $e): array => $this->eventRow($e))->all());
    }

    /** @return array<string, mixed> */
    private function row(ApiWebhookEndpoint $endpoint): array
    {
        return [...WebhookEndpointResource::of($endpoint), 'secret_prefix' => $endpoint->secret_prefix, 'consecutive_failures' => $endpoint->consecutive_failures];
    }

    /**
     * Whether an endpoint that has not taken the event yet will be tried again: its latest attempt
     * waits for a retry and the endpoint is still active.
     *
     * @param  Collection<int, ApiWebhookDelivery>  $deliveries
     */
    private function retrying(Collection $deliveries): bool
    {
        return $deliveries->groupBy('endpoint_id')->contains(static function (Collection $attempts): bool {
            $latest = $attempts->sortByDesc('id')->first();

            return $latest !== null && $latest->delivered_at === null && $latest->next_attempt_at?->isFuture() === true && $latest->endpoint?->isActive() === true;
        });
    }

    /** @return array<string, mixed> one line of the events table: what happened and how its deliveries went */
    private function eventRow(ApiEvent $event): array
    {
        $deliveries = $event->deliveries;

        return [
            'id' => $event->public_id, 'type' => $event->type, 'environment' => $event->environment, 'created_at' => $event->occurred_at?->toIso8601String(),
            'attempts' => $deliveries->count(),
            'endpoints' => $deliveries->pluck('endpoint_id')->unique()->count(),
            'delivered' => $deliveries->whereNotNull('delivered_at')->pluck('endpoint_id')->unique()->count(),
            'retrying' => $this->retrying($deliveries),
            'recent' => $event->occurred_at?->gt(now()->subMinutes(2)) ?? false,
            'last_status' => $deliveries->sortByDesc('id')->first()?->status_code,
        ];
    }
}
