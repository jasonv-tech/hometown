<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Webhooks;

use App\Enums\Platform\ApiKeyEnvironment;
use App\Models\Platform\ApiWebhookEndpoint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** An environment has at most 16 active endpoints; disabled ones do not count, and enabling one counts. */
final class WebhookEndpointLimitTest extends TestCase
{
    use PlatformHelpers;
    use RefreshDatabase;
    use WebhookHelpers;

    public function test_the_seventeenth_active_endpoint_is_refused(): void
    {
        $this->fakeDns();
        $this->receiver();
        $tenant = $this->tenant();
        [, $key] = $this->key($tenant);
        [, $test] = $this->key($tenant, ApiKeyEnvironment::Test);
        for ($i = 0; $i < 16; $i++) {
            $this->endpoint($tenant, url: "https://hooks.example.com/{$i}");
        }

        $body = ['url' => 'https://hooks.example.com/17', 'events' => ['estimate.completed']];

        $this->api('POST', 'webhook_endpoints', $key, $body)->assertStatus(422)->assertJsonPath('code', 'webhook_endpoint_limit')
            ->assertJsonPath('detail', 'The live environment already has 16 active webhook endpoints. Disable or delete one before adding another.');
        $this->api('POST', 'webhook_endpoints', $test, $body)->assertCreated();

        $first = ApiWebhookEndpoint::query()->where('environment', 'live')->orderBy('id')->firstOrFail();
        $this->api('PATCH', "webhook_endpoints/{$first->public_id}", $key, ['status' => 'disabled'])->assertOk();
        $this->api('POST', 'webhook_endpoints', $key, $body)->assertCreated();
        $this->api('PATCH', "webhook_endpoints/{$first->public_id}", $key, ['status' => 'active'])->assertStatus(422)->assertJsonPath('code', 'webhook_endpoint_limit');

        $this->api('DELETE', "webhook_endpoints/{$first->public_id}", $key)->assertNoContent();
        $this->assertSame(16, ApiWebhookEndpoint::query()->where('environment', 'live')->count());
    }
}
