<?php

declare(strict_types=1);

namespace Tests\Feature\Billing;

use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/** Sends a body to a Stripe webhook route the way Stripe signs it. */
trait StripeWebhookSigning
{
    /**
     * @param  array<string, mixed>  $body
     * @return TestResponse<Response>
     */
    protected function postSigned(TestCase $test, string $uri, array $body, string $secret): TestResponse
    {
        $payload = (string) json_encode($body);
        $timestamp = time();
        $signature = hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);

        return $test->call('POST', $uri, [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
        ], $payload);
    }

    /** @return array{id: string, object: string, type: string, api_version: string, created: int<1, max>, livemode: bool, data: array{object: array{id: string, object: string}}} */
    protected function billingEvent(string $id, string $type = 'invoice.paid'): array
    {
        return [
            'id' => $id,
            'object' => 'event',
            'type' => $type,
            'api_version' => '2025-09-30.clover',
            'created' => time(),
            'livemode' => false,
            'data' => ['object' => ['id' => 'in_test_1', 'object' => 'invoice']],
        ];
    }

    /** @return array{id: string, object: string, type: string, created: string, livemode: bool, related_object: array{id: string, type: string, url: string}} */
    protected function thinEvent(string $id, string $type): array
    {
        return [
            'id' => $id,
            'object' => 'v2.core.event',
            'type' => $type,
            'created' => now()->toIso8601ZuluString(),
            'livemode' => false,
            'related_object' => ['id' => 'mtr_test_1', 'type' => 'billing.meter', 'url' => '/v1/billing/meters/mtr_test_1'],
        ];
    }
}
