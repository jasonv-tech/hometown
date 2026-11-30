<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicApi\V1;

use App\Actions\Platform\ManageWebhookEndpoints;
use App\Enums\Platform\ApiEventType;
use App\Exceptions\PublicApi\Problem;
use App\Http\Controllers\PublicApi\V1\Concerns\StrictParams;
use App\Http\Resources\PublicApi\EventResource;
use App\Http\Resources\PublicApi\WebhookEndpointResource;
use App\Models\Platform\ApiWebhookEndpoint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** /v1/webhook_endpoints: the endpoints of the key's environment. The secret is in the answer to create and rotate_secret only. */
final readonly class WebhookEndpointController
{
    use StrictParams;

    public function __construct(private ManageWebhookEndpoints $endpoints) {}

    public function index(Request $request): JsonResponse
    {
        $this->onlyParams($request, ['limit', 'starting_after']);

        return $this->page($request, ApiWebhookEndpoint::query()->where('environment', $this->environment()), $this->find(...), static fn (ApiWebhookEndpoint $e): array => WebhookEndpointResource::of($e));
    }

    public function store(Request $request): JsonResponse
    {
        $this->onlyParams($request, ['url', 'description', 'events'], 'body');
        $data = $this->validated($request, creating: true);
        [$endpoint, $secret] = $this->endpoints->create($this->apiTenant(), $this->environment(), $data['url'] ?? '', $data['description'] ?? null, $data['events'] ?? []);

        return new JsonResponse(WebhookEndpointResource::of($endpoint, $secret), 201, ['Cache-Control' => 'no-store']);
    }

    public function show(string $id): JsonResponse
    {
        return new JsonResponse(WebhookEndpointResource::of($this->find($id)));
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $this->onlyParams($request, ['url', 'description', 'events', 'status'], 'body');
        $endpoint = $this->find($id);

        return new JsonResponse(WebhookEndpointResource::of($this->endpoints->update($endpoint, $this->validated($request, creating: false))));
    }

    public function destroy(string $id): Response
    {
        $this->endpoints->delete($this->find($id));

        return response()->noContent();
    }

    public function rotateSecret(string $id): JsonResponse
    {
        $endpoint = $this->find($id);
        $secret = $this->endpoints->rotate($endpoint);

        return new JsonResponse(WebhookEndpointResource::of($endpoint, $secret), 200, ['Cache-Control' => 'no-store']);
    }

    public function test(string $id): JsonResponse
    {
        return new JsonResponse(EventResource::of($this->endpoints->test($this->find($id))), 202);
    }

    /** @return array{url?: string, description?: string|null, events?: list<string>, status?: string} */
    private function validated(Request $request, bool $creating): array
    {
        $present = $creating ? 'required' : 'sometimes';

        /** @var array{url?: string, description?: string|null, events?: list<string>, status?: string} */
        return Validator::make($request->all(), [
            'url' => [$present, 'string', 'max:2048'],
            'description' => ['nullable', 'string', 'max:120'],
            'events' => [$present, 'array', 'min:1', 'max:'.count(ApiEventType::cases())],
            'events.*' => ['string', 'distinct', Rule::in(ApiEventType::subscribable())],
            'status' => ['sometimes', 'in:active,disabled'],
        ], [
            'events.*.in' => 'Each event is one of: '.implode(', ', ApiEventType::subscribable()).'.',
        ])->validate();
    }

    private function find(string $id): ApiWebhookEndpoint
    {
        return ApiWebhookEndpoint::query()->where('public_id', $id)->where('environment', $this->environment())->first()
            ?? throw Problem::make('not_found', 'No webhook endpoint with this id. A test key reads test endpoints and a live key reads live ones.', 'id');
    }
}
