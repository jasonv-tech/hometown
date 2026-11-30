<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Webhooks;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\Support\SignatureCheck;
use Tests\TestCase;

/** For 24 hours after a rotation a delivery carries two signatures, so a receiver can switch secrets without missing an event. */
final class WebhookSecretRotationOverlapTest extends TestCase
{
    use PlatformHelpers;
    use RefreshDatabase;
    use WebhookHelpers;

    public function test_both_secrets_verify_for_a_day_then_only_the_new_one(): void
    {
        $this->fakeDns();
        $this->receiver();
        [, $key] = $this->key($tenant = $this->tenant());
        [$endpoint, $old] = $this->endpoint($tenant);

        $new = $this->str($this->api('POST', "webhook_endpoints/{$endpoint->public_id}/rotate_secret", $key)->assertOk()->assertJsonPath('id', $endpoint->public_id)->json('secret'));
        $this->assertNotSame($old, $new);

        $this->api('POST', "webhook_endpoints/{$endpoint->public_id}/test", $key)->assertStatus(202);
        [$body, $header] = [$this->deliveredRaw(), $this->deliveredHeader('Hometown-Signature')];
        $this->assertSame(2, substr_count($header, 'v1='));
        $this->assertTrue(SignatureCheck::verify($body, $header, $new, now()->getTimestamp()));
        $this->assertTrue(SignatureCheck::verify($body, $header, $old, now()->getTimestamp()));

        $this->travel(25)->hours();
        $this->api('POST', "webhook_endpoints/{$endpoint->public_id}/test", $key)->assertStatus(202);
        $this->assertCount(2, $this->received);
        [$body, $header] = [$this->deliveredRaw(1), $this->deliveredHeader('Hometown-Signature', 1)];
        $this->assertSame(1, substr_count($header, 'v1='));
        $this->assertTrue(SignatureCheck::verify($body, $header, $new, now()->getTimestamp()));
        $this->assertFalse(SignatureCheck::verify($body, $header, $old, now()->getTimestamp()));
    }

    public function test_the_secret_is_stored_encrypted(): void
    {
        $this->fakeDns();
        $this->receiver();
        [$endpoint, $secret] = $this->endpoint($this->tenant());

        $stored = $this->str(DB::table('api_webhook_endpoints')->where('id', $endpoint->id)->value('secret_encrypted'));
        $this->assertStringNotContainsString($secret, $stored);
        $this->assertSame($secret, decrypt($stored, false));
        $this->assertSame(substr($secret, 0, 12), $endpoint->secret_prefix);
    }
}
