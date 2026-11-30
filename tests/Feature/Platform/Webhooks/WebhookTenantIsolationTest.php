<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Webhooks;

use App\Actions\Platform\EventEmitter;
use App\Enums\Platform\ApiEventType;
use App\Enums\Platform\ApiKeyEnvironment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** Another tenant's endpoints and events read as not found, and an event never reaches another tenant's endpoint. */
final class WebhookTenantIsolationTest extends TestCase
{
    use PlatformHelpers;
    use RefreshDatabase;
    use WebhookHelpers;

    public function test_another_tenant_cannot_see_or_touch_an_endpoint_or_an_event(): void
    {
        $this->fakeDns();
        $this->receiver();
        $a = $this->tenant();
        [$endpoint] = $this->endpoint($a);
        $event = resolve(EventEmitter::class)->emit($a, 'live', ApiEventType::EstimateCompleted, ['id' => 'est_1']);
        [, $other] = $this->key($this->tenant());

        foreach ([['GET', ''], ['PATCH', ''], ['DELETE', ''], ['POST', '/rotate_secret'], ['POST', '/test']] as [$method, $suffix]) {
            $this->api($method, "webhook_endpoints/{$endpoint->public_id}{$suffix}", $other, $method === 'PATCH' ? ['description' => 'mine'] : [])->assertNotFound();
        }

        $this->api('GET', "events/{$event->public_id}", $other)->assertNotFound();
        $this->api('POST', "events/{$event->public_id}/redeliver", $other)->assertNotFound();
        $this->api('GET', 'webhook_endpoints', $other)->assertOk()->assertJsonCount(0, 'data');
        $this->api('GET', 'events', $other)->assertOk()->assertJsonCount(0, 'data');
        $this->assertSame('test', $endpoint->refresh()->description);
    }

    public function test_an_event_reaches_only_its_tenant_and_environment(): void
    {
        $this->fakeDns();
        $this->receiver();
        $a = $this->tenant();
        $b = $this->tenant();
        $this->endpoint($a, 'test');
        $this->endpoint($b, 'live', url: 'https://hooks.example.com/b');
        [, $testKey] = $this->key($a, ApiKeyEnvironment::Test);

        resolve(EventEmitter::class)->emit($a, 'live', ApiEventType::EstimateCompleted, ['id' => 'est_1']);

        $this->assertSame([], $this->received);
        $this->api('GET', 'events', $testKey)->assertOk()->assertJsonCount(0, 'data');
        $this->api('GET', 'webhook_endpoints', $testKey)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.environment', 'test');
    }
}
