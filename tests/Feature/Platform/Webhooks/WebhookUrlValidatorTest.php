<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Webhooks;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Iterator;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** A URL Hometown will not deliver to is refused when it is saved, with the cause in detail (OWASP API7). */
final class WebhookUrlValidatorTest extends TestCase
{
    use PlatformHelpers;
    use RefreshDatabase;
    use WebhookHelpers;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeDns(['private.example.com' => ['93.184.216.36', '10.0.0.5'], 'redirect.example.com' => ['93.184.216.37']]);
        Http::fake([
            'https://redirect.example.com/*' => Http::response('', 302, ['Location' => 'https://elsewhere.example.com/']),
            'https://hooks.example.com/*' => Http::response('', 405),
        ]);
    }

    /** @return Iterator<string, array{string, string}> */
    public static function refused(): Iterator
    {
        yield 'plain http' => ['http://hooks.example.com/hometown', 'The URL must use HTTPS.'];
        yield 'a private address' => ['https://10.0.0.1/hooks', '10.0.0.1 is not a public address.'];
        yield 'the metadata address' => ['https://169.254.169.254/latest/meta-data', '169.254.169.254 is not a public address.'];
        yield 'localhost' => ['https://localhost/hooks', 'localhost is a local name. Use a host that resolves to a public address.'];
        yield 'IPv6 loopback' => ['https://[::1]/hooks', '::1 is not a public address.'];
        yield 'a host with one private address' => ['https://private.example.com/hooks', 'private.example.com resolves to 10.0.0.5, which is not a public address.'];
        yield 'a redirect' => ['https://redirect.example.com/hooks', 'The URL answers with a redirect (302). Hometown does not follow redirects; use the address it redirects to.'];
        yield 'no DNS record' => ['https://nowhere.example.com/hooks', 'nowhere.example.com does not resolve. Check the host name, or wait for its DNS record to publish.'];
        yield 'a low port' => ['https://hooks.example.com:22/hooks', 'The URL must use port 443 or a port from 1024 to 65535, not 22.'];
        // An invented credential (example.com), which the validator must refuse; secret scanners flag it.
        yield 'credentials' => ['https://user:pass@hooks.example.com/hooks', 'The URL must not carry a user name or password. Verify deliveries with the signature instead.'];
    }

    #[DataProvider('refused')]
    public function test_the_url_is_refused_with_its_cause(string $url, string $detail): void
    {
        [, $secret] = $this->key($this->tenant());

        $this->api('POST', 'webhook_endpoints', $secret, ['url' => $url, 'events' => ['estimate.completed']])
            ->assertStatus(422)->assertJsonPath('code', 'webhook_url_rejected')->assertJsonPath('param', 'url')->assertJsonPath('detail', $detail);
        $this->assertDatabaseCount('api_webhook_endpoints', 0);
    }

    public function test_a_public_https_url_is_saved_and_its_secret_shown_once(): void
    {
        [, $secret] = $this->key($this->tenant());

        $created = $this->api('POST', 'webhook_endpoints', $secret, ['url' => 'https://hooks.example.com/hometown', 'description' => 'production', 'events' => ['estimate.completed', 'credits.low']])
            ->assertCreated()->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('object', 'webhook_endpoint')->assertJsonPath('status', 'active')->assertJsonPath('environment', 'live')
            ->assertJsonPath('api_version', '2026-10-05')->assertJsonPath('events', ['estimate.completed', 'credits.low']);

        $this->assertMatchesRegularExpression('/^hwsec_[0-9a-f]{48}$/', $this->str($created->json('secret')));
        $this->api('GET', 'webhook_endpoints/'.$this->str($created->json('id')), $secret)->assertOk()->assertJsonMissingPath('secret');
    }

    public function test_an_event_that_does_not_exist_is_named_in_the_error(): void
    {
        [, $secret] = $this->key($this->tenant());

        $this->api('POST', 'webhook_endpoints', $secret, ['url' => 'https://hooks.example.com/hometown', 'events' => ['estimate.done']])
            ->assertStatus(422)->assertJsonPath('code', 'validation_failed')->assertJsonPath('errors.0.param', 'events.0');
        $this->api('POST', 'webhook_endpoints', $secret, ['url' => 'https://hooks.example.com/hometown', 'events' => ['webhook.test']])
            ->assertStatus(422)->assertJsonPath('errors.0.param', 'events.0');
    }

    public function test_a_key_without_the_scope_cannot_manage_endpoints(): void
    {
        [, $secret] = $this->key($this->tenant(), scopes: ['estimates:read']);

        $this->api('GET', 'webhook_endpoints', $secret)->assertStatus(403)->assertJsonPath('code', 'scope_missing');
        $this->api('GET', 'events', $secret)->assertStatus(403)->assertJsonPath('code', 'scope_missing');
    }

    public function test_creating_an_endpoint_keeps_no_copy_of_its_secret_for_a_replay(): void
    {
        [, $secret] = $this->key($this->tenant());
        $body = ['url' => 'https://hooks.example.com/hometown', 'events' => ['estimate.completed']];

        $first = $this->api('POST', 'webhook_endpoints', $secret, $body, ['Idempotency-Key' => 'same'])->assertCreated();
        $second = $this->api('POST', 'webhook_endpoints', $secret, $body, ['Idempotency-Key' => 'same'])->assertCreated();

        $this->assertNotSame($first->json('id'), $second->json('id'));
        $this->assertDatabaseCount('idempotency_keys', 0);
    }
}
