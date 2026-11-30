<?php

// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

declare(strict_types=1);

namespace Hometown\Estimator\Tests;

use Hometown\Estimator\ApiVersion;
use Hometown\Estimator\Exception\ConnectionException;
use Hometown\Estimator\Exception\HometownException;
use Hometown\Estimator\Exception\RateLimitedException;
use Hometown\Estimator\Hometown;
use Hometown\Estimator\Http\HttpRequest;
use Hometown\Estimator\Http\Operation;
use Hometown\Estimator\Http\Options;
use Hometown\Estimator\Http\Transport;
use Hometown\Estimator\Version;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class TransportTest extends TestCase
{
    private const PRICED = ['id' => 'est_1', 'object' => 'estimate', 'status' => 'priced', 'environment' => 'test', 'created_at' => '2026-10-10'];

    public function test_every_request_carries_the_key_the_pinned_version_and_the_client(): void
    {
        $fake = (new FakeSender())->answer(200, self::PRICED);
        $this->client($fake)->estimates->retrieve('est_1');

        $request = $fake->request(0);
        $this->assertSame('GET', $request->method);
        $this->assertSame('https://api.example.test/v1/estimates/est_1', $request->url);
        $this->assertSame('Bearer hw_test_example', $request->headers['Authorization'] ?? null);
        $this->assertSame(ApiVersion::VALUE, $request->headers['Hometown-Version'] ?? null);
        $this->assertSame('hometown-estimator-php/'.Version::SDK, $request->headers['User-Agent'] ?? null);
        $this->assertSame('application/json', $request->headers['Accept'] ?? null);
        $this->assertArrayNotHasKey('Content-Type', $request->headers);
        $this->assertArrayNotHasKey('Idempotency-Key', $request->headers);
    }

    public function test_path_parameters_are_encoded_and_unset_query_parameters_left_out(): void
    {
        $list = ['object' => 'list', 'data' => [], 'has_more' => false];
        $fake = (new FakeSender())->answer(200, $list)->answer(200, $list);
        $hometown = $this->client($fake);
        $hometown->records->list('jobs/../x', limit: 5);
        $hometown->usage->retrieve(from: '2026-10-01', groupBy: 'day');

        $this->assertSame('https://api.example.test/v1/records/jobs%2F..%2Fx?limit=5', $fake->request(0)->url);
        $this->assertSame('https://api.example.test/v1/usage?from=2026-10-01&group_by=day', $fake->request(1)->url);
    }

    public function test_a_204_returns_nothing(): void
    {
        $fake = (new FakeSender())->answer(204);
        $this->client($fake)->estimates->delete('est_1');

        $this->assertSame('DELETE', $fake->request(0)->method);
    }

    #[TestWith(['', 'https://api.example.test'])]
    #[TestWith(['hw_test_example', 'file:///etc/passwd'])]
    public function test_bad_options_fail_before_sending(string $apiKey, string $baseUrl): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Hometown($apiKey, $baseUrl, sender: new FakeSender());
    }

    public function test_each_create_gets_a_fresh_idempotency_key_with_the_json_body(): void
    {
        $fake = (new FakeSender())->answer(200, self::PRICED)->answer(200, self::PRICED);
        $hometown = $this->client($fake);
        $hometown->estimates->create(['input' => ['text' => 'Paint a bedroom']]);
        $hometown->estimates->create(['input' => ['text' => 'Paint a bedroom']]);

        $first = $fake->request(0)->headers['Idempotency-Key'] ?? '';
        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $first);
        $this->assertNotSame($first, $fake->request(1)->headers['Idempotency-Key'] ?? '');
        $this->assertSame('application/json', $fake->request(0)->headers['Content-Type'] ?? null);
        $this->assertSame(['input' => ['text' => 'Paint a bedroom']], $fake->body(0));
    }

    public function test_the_idempotency_key_you_pass_is_sent_on_create_follow_up_and_new_customers(): void
    {
        $fake = (new FakeSender())->answer(200, self::PRICED)->answer(200, self::PRICED)->answer(201, ['id' => 'cus_1']);
        $hometown = $this->client($fake);
        $hometown->estimates->create(['input' => ['text' => 'x']], ['idempotency_key' => 'order-1']);
        $hometown->estimates->followUp('est_1', ['input' => ['messages' => [['role' => 'customer', 'content' => 'About 100 feet']]]], ['idempotency_key' => 'order-2']);
        $hometown->customers->create(['external_id' => 'crm-1'], ['idempotency_key' => 'order-3']);

        $this->assertSame(['order-1', 'order-2', 'order-3'], array_map(static fn(HttpRequest $request): ?string => $request->headers['Idempotency-Key'] ?? null, $fake->sent));
    }

    public function test_429_and_503_wait_retry_after_and_keep_the_idempotency_key(): void
    {
        $fake = (new FakeSender())
            ->answer(429, FakeSender::problem('rate_limited', 429), ['Retry-After' => '3'])
            ->answer(503, FakeSender::problem('model_unavailable', 503), ['Retry-After' => '2'])
            ->answer(200, self::PRICED);
        $slept = [];
        $transport = new Transport(new Options('hw_test_example', 'https://api.example.test/v1', 2, 60, 5.0), $fake, static function (int $seconds) use (&$slept): void {
            $slept[] = $seconds;
        });

        $answer = $transport->request(new Operation('POST', '/estimates', body: ['input' => ['text' => 'x']], idempotent: true));

        $this->assertSame(self::PRICED, $answer);
        $this->assertSame([3, 2], $slept);
        $this->assertCount(1, array_unique(array_map(static fn(HttpRequest $request): string => $request->headers['Idempotency-Key'] ?? '', $fake->sent)));
    }

    public function test_retries_stop_after_max_retries(): void
    {
        $fake = (new FakeSender())
            ->answer(429, FakeSender::problem('rate_limited', 429), ['Retry-After' => '0'])
            ->answer(429, FakeSender::problem('rate_limited', 429), ['Retry-After' => '0']);

        try {
            $this->client($fake, maxRetries: 1)->tasks->list();
            self::fail('The second 429 was not thrown.');
        } catch (RateLimitedException) {
            $this->assertCount(2, $fake->sent);
        }
    }

    public function test_no_retry_without_retry_after_past_max_retry_wait_or_on_other_statuses(): void
    {
        $fake = (new FakeSender())
            ->answer(503, FakeSender::problem('service_unavailable', 503))
            ->answer(429, FakeSender::problem('daily_quota_reached', 429), ['Retry-After' => '3600'])
            ->answer(500, FakeSender::problem('internal_error', 500), ['Retry-After' => '0']);
        $hometown = $this->client($fake);
        $thrown = 0;
        for ($i = 0; $i < 3; $i++) {
            try {
                $hometown->balance->retrieve();
            } catch (HometownException) {
                $thrown++;
            }
        }

        $this->assertSame(3, $thrown);
        $this->assertCount(3, $fake->sent);
    }

    public function test_retry_after_as_an_http_date(): void
    {
        $fake = (new FakeSender())
            ->answer(429, FakeSender::problem('rate_limited', 429), ['Retry-After' => gmdate('D, d M Y H:i:s', time() - 5).' GMT'])
            ->answer(200, ['object' => 'balance']);
        $this->client($fake)->balance->retrieve();

        $this->assertCount(2, $fake->sent);
    }

    public function test_a_failure_to_connect_is_a_connection_exception(): void
    {
        $fake = (new FakeSender())->fail(new ConnectionException('The request failed.'));

        $this->expectException(ConnectionException::class);
        $this->client($fake)->account->retrieve();
    }

    private function client(FakeSender $fake, int $maxRetries = 2): Hometown
    {
        return new Hometown('hw_test_example', 'https://api.example.test/v1', $maxRetries, sender: $fake);
    }
}
