<?php

declare(strict_types=1);

namespace App\Actions\Platform;

use App\Domain\Platform\WebhookTarget;
use App\Domain\Platform\WebhookUrlRejected;
use App\Enums\Platform\ApiEventType;
use App\Exceptions\PublicApi\Problem;
use App\Http\Resources\PublicApi\WebhookEndpointResource;
use App\Models\Platform\ApiEvent;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\ApiWebhookEndpoint;
use App\Services\Platform\WebhookSigner;
use App\Services\Platform\WebhookUrlValidator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Creating, changing, rotating, testing and deleting webhook endpoints, the same for the API and the
 * dashboard. A URL is checked when it is saved, a redirect included; at most 16 endpoints of an
 * environment are active at once. Errors are the API's Problems; the dashboard shows their detail.
 */
final readonly class ManageWebhookEndpoints
{
    public function __construct(private WebhookUrlValidator $urls, private WebhookSigner $signer, private EventEmitter $events) {}

    /**
     * @param  list<string>  $events
     * @return array{0: ApiWebhookEndpoint, 1: string} the endpoint and its secret, shown once
     *
     * @throws Problem
     */
    public function create(ApiTenant $tenant, string $environment, string $url, ?string $description, array $events): array
    {
        $this->accept($url);
        $secret = $this->signer->newSecret();

        $endpoint = DB::transaction(function () use ($tenant, $environment, $url, $description, $events, $secret): ApiWebhookEndpoint {
            ApiTenant::query()->whereKey($tenant->id)->lockForUpdate()->first();
            $this->belowLimit($tenant, $environment);

            return ApiWebhookEndpoint::query()->withoutGlobalScopes()->create([
                'api_tenant_id' => $tenant->id, 'environment' => $environment, 'url' => $url, 'description' => $description,
                'secret_encrypted' => $secret, 'secret_prefix' => substr($secret, 0, 12), 'events' => array_values(array_unique($events)),
                'api_version' => $tenant->api_version?->format('Y-m-d') ?? config('platform.current_version'), 'status' => ApiWebhookEndpoint::ACTIVE,
            ]);
        });

        return [$endpoint, $secret];
    }

    /**
     * @param  array{url?: string, description?: string|null, events?: list<string>, status?: string}  $changes
     *
     * @throws Problem
     */
    public function update(ApiWebhookEndpoint $endpoint, array $changes): ApiWebhookEndpoint
    {
        if (isset($changes['url']) && $changes['url'] !== $endpoint->url) {
            $this->accept($changes['url']);
        }

        return DB::transaction(function () use ($endpoint, $changes): ApiWebhookEndpoint {
            $tenant = ApiTenant::query()->whereKey($endpoint->api_tenant_id)->lockForUpdate()->firstOrFail();
            $fields = array_intersect_key($changes, array_flip(['url', 'description', 'events']));
            if (isset($fields['events'])) {
                $fields['events'] = array_values(array_unique($fields['events']));
            }

            if (($changes['status'] ?? null) === ApiWebhookEndpoint::ACTIVE && ! $endpoint->isActive()) {
                $this->belowLimit($tenant, $endpoint->environment);
                $fields += ['status' => ApiWebhookEndpoint::ACTIVE, 'disabled_reason' => null, 'consecutive_failures' => 0];
            } elseif (($changes['status'] ?? null) === ApiWebhookEndpoint::DISABLED && $endpoint->isActive()) {
                $fields += ['status' => ApiWebhookEndpoint::DISABLED, 'disabled_reason' => 'disabled_by_owner'];
            }

            $endpoint->forceFill($fields)->save();

            return $endpoint;
        });
    }

    /** A new secret; the previous one keeps signing beside it for platform.webhooks.rotation_overlap_hours. */
    public function rotate(ApiWebhookEndpoint $endpoint): string
    {
        $secret = $this->signer->newSecret();
        DB::transaction(function () use ($endpoint, $secret): void {
            // Two rotations at once take turns, so neither caller is handed a secret the other just replaced.
            $current = ApiWebhookEndpoint::query()->withoutGlobalScopes()->whereKey($endpoint->id)->lockForUpdate()->firstOrFail();
            $current->forceFill([
                'previous_secret_encrypted' => $current->secret_encrypted,
                'previous_secret_expires_at' => now()->addHours((int) config('platform.webhooks.rotation_overlap_hours')),
                'secret_encrypted' => $secret,
                'secret_prefix' => substr($secret, 0, 12),
            ])->save();
            $endpoint->setRawAttributes($current->getAttributes(), true);
        });

        return $secret;
    }

    /** Sends webhook.test to this endpoint alone, signed like any other event. */
    public function test(ApiWebhookEndpoint $endpoint): ApiEvent
    {
        $tenant = ApiTenant::query()->findOrFail($endpoint->api_tenant_id);

        return $this->events->emit($tenant, $endpoint->environment, ApiEventType::WebhookTest, WebhookEndpointResource::of($endpoint), $endpoint->public_id, only: [$endpoint]);
    }

    public function delete(ApiWebhookEndpoint $endpoint): void
    {
        $endpoint->delete();
    }

    /** @throws Problem */
    private function accept(string $url): void
    {
        try {
            $target = $this->urls->check($url);
        } catch (WebhookUrlRejected $webhookUrlRejected) {
            throw Problem::make('webhook_url_rejected', $webhookUrlRejected->getMessage(), 'url');
        }

        $this->noRedirect($target);
    }

    /** One GET, pinned to the checked address: a URL that redirects is refused now, not at the first delivery. */
    private function noRedirect(WebhookTarget $target): void
    {
        try {
            $status = Http::withOptions($target->httpOptions())
                ->timeout(5)->connectTimeout(5)->withHeaders(['User-Agent' => 'Hometown-Webhooks/1.0 (+https://developers.wfskills.com/docs/webhooks)'])
                ->get($target->url)->status();
        } catch (ConnectionException) {
            return;
        }

        if ($status >= 300 && $status < 400) {
            throw Problem::make('webhook_url_rejected', "The URL answers with a redirect ({$status}). Hometown does not follow redirects; use the address it redirects to.", 'url');
        }
    }

    /** @throws Problem */
    private function belowLimit(ApiTenant $tenant, string $environment): void
    {
        $limit = (int) config('platform.webhooks.max_endpoints');
        $active = ApiWebhookEndpoint::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)
            ->where('environment', $environment)->where('status', ApiWebhookEndpoint::ACTIVE)->count();
        if ($active >= $limit) {
            throw Problem::make('webhook_endpoint_limit', "The {$environment} environment already has {$limit} active webhook endpoints. Disable or delete one before adding another.");
        }
    }
}
