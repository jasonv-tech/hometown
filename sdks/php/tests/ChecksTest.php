<?php

// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

declare(strict_types=1);

namespace Hometown\Estimator\Tests;

use Hometown\Estimator\Exception\HometownException;
use Hometown\Estimator\Hometown;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

/** What the caller passes is checked before anything is sent; an answer that cannot be read is said so. */
final class ChecksTest extends TestCase
{
    #[TestWith(['', 'https://api.example.test/v1', 2, 1.0])]
    #[TestWith(["hw_test_x\r\nX-Injected: 1", 'https://api.example.test/v1', 2, 1.0])]
    #[TestWith(['hw_test_x', 'http://api.example.test/v1', 2, 1.0])]
    #[TestWith(['hw_test_x', 'https://api.example.test/v1', -1, 1.0])]
    #[TestWith(['hw_test_x', 'https://api.example.test/v1', 2, 0.0])]
    #[TestWith(['hw_test_x', 'https://api.example.test/v1', 2, 0.0004])]
    #[TestWith(['hw_test_x', 'https://api.example.test/v1?x=1', 2, 1.0])]
    #[TestWith(['hw_test_x', 'https://api.example.test/v1#f', 2, 1.0])]
    public function test_wrong_options_fail_before_sending(string $apiKey, string $baseUrl, int $maxRetries, float $timeout): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Hometown($apiKey, $baseUrl, $maxRetries, timeout: $timeout, sender: new FakeSender());
    }

    public function test_http_is_accepted_for_localhost_and_a_trailing_slash_is_dropped(): void
    {
        $fake = (new FakeSender())->answer(200, ['object' => 'balance']);
        (new Hometown('hw_test_example', 'http://127.0.0.1:8139/v1/', sender: $fake))->balance->retrieve();

        $this->assertSame('http://127.0.0.1:8139/v1/balance', $fake->request(0)->url);
    }

    #[TestWith([''])]
    #[TestWith(['.'])]
    #[TestWith(['..'])]
    public function test_an_id_that_would_reach_another_endpoint_is_refused(string $id): void
    {
        $fake = new FakeSender();
        try {
            (new Hometown('hw_test_example', sender: $fake))->customers->listEstimates($id);
            self::fail('Nothing was thrown.');
        } catch (InvalidArgumentException) {
            $this->assertSame([], $fake->sent);
        }
    }

    #[TestWith([''])]
    #[TestWith(["order-1\r\nX-Injected: yes"])]
    public function test_a_bad_idempotency_key_is_refused(string $key): void
    {
        $fake = new FakeSender();
        try {
            (new Hometown('hw_test_example', sender: $fake))->estimates->create(['input' => ['text' => 'x']], ['idempotency_key' => $key]);
            self::fail('Nothing was thrown.');
        } catch (InvalidArgumentException) {
            $this->assertSame([], $fake->sent);
        }
    }

    #[TestWith([200, ''])]
    #[TestWith([202, ''])]
    #[TestWith([200, '<html>maintenance</html>'])]
    #[TestWith([200, '[1, 2]'])]
    #[TestWith([100, ''])]
    public function test_an_answer_that_is_not_a_json_object_is_a_hometown_exception(int $status, string $body): void
    {
        $fake = (new FakeSender())->answer($status, $body, ['X-Request-Id' => 'req_proxy']);
        try {
            (new Hometown('hw_test_example', maxRetries: 0, sender: $fake))->balance->retrieve();
            self::fail('Nothing was thrown.');
        } catch (HometownException $hometownException) {
            $this->assertSame([$status, 'req_proxy'], [$hometownException->status, $hometownException->requestId]);
        }
    }

    public function test_a_retry_after_that_is_neither_seconds_nor_a_date_is_not_waited_for(): void
    {
        $fake = (new FakeSender())->answer(429, FakeSender::problem('rate_limited', 429), ['Retry-After' => '1.5']);
        try {
            (new Hometown('hw_test_example', sender: $fake))->balance->retrieve();
            self::fail('Nothing was thrown.');
        } catch (HometownException $hometownException) {
            $this->assertNull($hometownException->retryAfter);
            $this->assertCount(1, $fake->sent);
        }
    }

    public function test_a_per_call_timeout_is_checked_too(): void
    {
        $fake = new FakeSender();
        try {
            (new Hometown('hw_test_example', sender: $fake))->balance->retrieve(['timeout' => 0.0]);
            self::fail('Nothing was thrown.');
        } catch (InvalidArgumentException) {
            $this->assertSame([], $fake->sent);
        }
    }
}
