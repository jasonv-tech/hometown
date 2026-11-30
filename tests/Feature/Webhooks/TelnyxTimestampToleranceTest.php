<?php

declare(strict_types=1);

namespace Tests\Feature\Webhooks;

use Illuminate\Testing\TestResponse;
use Override;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * Telnyx signs "timestamp|body", but nothing checked the timestamp: a signed
 * delivery stayed valid forever, so anyone who saw one could replay an inbound
 * SMS into the assistant a day later. Five minutes either way is accepted.
 */
final class TelnyxTimestampToleranceTest extends TestCase
{
    /** @var non-empty-string */
    private string $secretKey;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $pair = sodium_crypto_sign_keypair();
        $this->secretKey = sodium_crypto_sign_secretkey($pair);
        config(['services.telnyx.public_key' => base64_encode(sodium_crypto_sign_publickey($pair))]);
    }

    public function test_a_delivery_signed_four_minutes_ago_is_accepted(): void
    {
        $this->deliver(time() - 240)->assertOk();
    }

    public function test_a_delivery_signed_six_minutes_ago_is_a_replay(): void
    {
        $this->deliver(time() - 360)->assertUnauthorized();
    }

    public function test_a_delivery_dated_six_minutes_ahead_is_refused_too(): void
    {
        $this->deliver(time() + 360)->assertUnauthorized();
    }

    /** @return TestResponse<Response> */
    private function deliver(int $timestamp): TestResponse
    {
        $body = (string) json_encode(['data' => ['event_type' => 'number_order.complete', 'payload' => []]]);
        $signature = base64_encode(sodium_crypto_sign_detached($timestamp.'|'.$body, $this->secretKey));

        return $this->call('POST', '/api/webhooks/telnyx', [], [], [], [
            'HTTP_TELNYX_SIGNATURE_ED25519' => $signature,
            'HTTP_TELNYX_TIMESTAMP' => (string) $timestamp,
            'CONTENT_TYPE' => 'application/json',
        ], $body);
    }
}
