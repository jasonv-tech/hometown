<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Webhooks;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\Support\SignatureCheck;
use Tests\TestCase;

/** A delivery is signed so a receiver can check it in four steps, and an altered or stale one fails. */
final class WebhookSignatureTest extends TestCase
{
    use PlatformHelpers;
    use RefreshDatabase;
    use WebhookHelpers;

    public function test_a_receiver_verifies_the_delivery_in_four_steps(): void
    {
        $this->fakeDns();
        $this->receiver();
        $this->travelTo(now()->setTime(12, 0));
        [, $key] = $this->key($tenant = $this->tenant());
        [$endpoint, $secret] = $this->endpoint($tenant);

        $this->api('POST', "webhook_endpoints/{$endpoint->public_id}/test", $key)->assertStatus(202)->assertJsonPath('type', 'webhook.test');

        $this->assertCount(1, $this->received);
        $body = $this->deliveredRaw();
        $header = $this->deliveredHeader('Hometown-Signature');

        // 1: split the header. 2: rebuild "t.body". 3: HMAC-SHA256 with the secret. 4: compare, and check t.
        $this->assertSame(1, preg_match('/^t=(\d+),v1=([0-9a-f]{64})$/', $header, $parts));
        $t = (int) $parts[1];
        $this->assertTrue(hash_equals(hash_hmac('sha256', $t.'.'.$body, $secret), $parts[2]));
        $this->assertLessThanOrEqual(300, abs(now()->getTimestamp() - $t));
        $this->assertTrue(SignatureCheck::verify($body, $header, $secret, now()->getTimestamp()));
        $this->assertFalse(SignatureCheck::verify($body.' ', $header, $secret, now()->getTimestamp()), 'an altered body fails');
        $this->assertFalse(SignatureCheck::verify($body, $header, $secret, now()->addMinutes(6)->getTimestamp()), 'a t six minutes old fails');
        $this->assertFalse(SignatureCheck::verify($body, $header, 'hwsec_'.str_repeat('0', 48), now()->getTimestamp()), 'another secret fails');
    }

    public function test_the_delivery_carries_the_event_id_the_version_and_the_documented_body(): void
    {
        $this->fakeDns();
        $this->receiver();
        [, $key] = $this->key($tenant = $this->tenant());
        [$endpoint] = $this->endpoint($tenant);

        $event = $this->api('POST', "webhook_endpoints/{$endpoint->public_id}/test", $key)->assertStatus(202);

        $this->assertSame($event->json('id'), $this->deliveredHeader('Hometown-Event-Id'));
        $this->assertSame('2026-10-05', $this->deliveredHeader('Hometown-Version'));
        $this->assertStringStartsWith('application/json', $this->deliveredHeader('Content-Type'));
        $this->assertStringStartsWith('Hometown-Webhooks/', $this->deliveredHeader('User-Agent'));
        $this->assertSame(['id', 'object', 'type', 'api_version', 'environment', 'created_at', 'data'], array_keys($this->delivered()));
        $this->assertSame(['event', 'webhook.test', 'live'], [$this->deliveredAt('object'), $this->deliveredAt('type'), $this->deliveredAt('environment')]);
        $this->assertSame($endpoint->public_id, $this->deliveredAt('data.object.id'));
        $this->assertArrayNotHasKey('secret', $this->arr($this->deliveredAt('data.object')));
    }
}
