<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Webhooks;

use App\Models\Platform\ApiWebhookDelivery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** webhook.test reaches the endpoint under test whatever it subscribes to, disabled or not, once, and never disables it. */
final class WebhookTestEventTest extends TestCase
{
    use PlatformHelpers;
    use RefreshDatabase;
    use WebhookHelpers;

    public function test_a_test_event_reaches_only_the_endpoint_under_test(): void
    {
        $this->fakeDns();
        $this->receiver();
        [, $key] = $this->key($tenant = $this->tenant());
        [$tested] = $this->endpoint($tenant, events: ['credits.low']);
        $this->endpoint($tenant, events: ['credits.low'], url: 'https://hooks.example.com/other');

        $event = $this->api('POST', "webhook_endpoints/{$tested->public_id}/test", $key)->assertStatus(202)->assertJsonPath('object', 'event')->assertJsonPath('type', 'webhook.test');

        $this->assertCount(1, $this->received);
        $this->assertSame('https://hooks.example.com/hometown', $this->received[0]->url());
        $this->api('GET', 'events/'.$this->str($event->json('id')), $key)->assertOk()->assertJsonPath('deliveries.0.endpoint', $tested->public_id)
            ->assertJsonPath('deliveries.0.status_code', 200)->assertJsonPath('deliveries.0.attempt', 1);
    }

    public function test_a_failed_test_is_tried_once_and_a_disabled_endpoint_still_gets_it(): void
    {
        $this->fakeDns();
        $this->receiver(500);
        [, $key] = $this->key($tenant = $this->tenant());
        [$endpoint] = $this->endpoint($tenant);
        $this->api('PATCH', "webhook_endpoints/{$endpoint->public_id}", $key, ['status' => 'disabled'])->assertOk()->assertJsonPath('disabled_reason', 'disabled_by_owner');

        $this->api('POST', "webhook_endpoints/{$endpoint->public_id}/test", $key)->assertStatus(202);

        $this->assertCount(1, $this->received);
        $this->assertNull(ApiWebhookDelivery::query()->sole()->next_attempt_at);
        $this->assertSame(['disabled', 0], [$endpoint->refresh()->status, $endpoint->consecutive_failures]);
        $this->api('PATCH', "webhook_endpoints/{$endpoint->public_id}", $key, ['status' => 'active'])->assertOk()->assertJsonPath('status', 'active')->assertJsonPath('disabled_reason', null);
    }
}
