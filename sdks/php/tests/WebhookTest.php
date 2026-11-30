<?php

// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

declare(strict_types=1);

namespace Hometown\Estimator\Tests;

use Hometown\Estimator\Exception\WebhookSignatureException;
use Hometown\Estimator\Webhook;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** A delivery the API signed, with both secrets of a rotation. */
final class WebhookTest extends TestCase
{
    public function test_the_current_secret_verifies_and_returns_the_event(): void
    {
        $vector = self::vector();
        $event = Webhook::verify($vector['payload'], $vector['header'], $vector['secret'], now: $vector['timestamp'] + 10);

        $this->assertSame(['evt_01JA0F3W9K2M7X5N8Q4R6T1V0Z', 'estimate.completed'], [$event['id'], $event['type']]);
    }

    public function test_the_previous_secret_verifies_during_a_rotation(): void
    {
        $vector = self::vector();
        $event = Webhook::verify($vector['payload'], $vector['header'], $vector['previous_secret'], now: $vector['timestamp'] + 10);

        $this->assertSame('event', $event['object']);
    }

    /** @return iterable<string, array{string, ?string, string, int}> */
    public static function badDeliveries(): iterable
    {
        $vector = self::vector();
        $now = $vector['timestamp'] + 10;

        yield 'altered body' => [$vector['payload'].' ', $vector['header'], $vector['secret'], $now];
        yield 'another secret' => [$vector['payload'], $vector['header'], 'hwsec_'.str_repeat('0', 48), $now];
        yield 'past the tolerance' => [$vector['payload'], $vector['header'], $vector['secret'], $now + 300];
        yield 'missing header' => [$vector['payload'], null, $vector['secret'], $now];
        yield 'no v1' => [$vector['payload'], "t={$vector['timestamp']}", $vector['secret'], $now];
        yield 'from the future' => [$vector['payload'], $vector['header'], $vector['secret'], $vector['timestamp'] - 400];
        yield 'a malformed t' => [$vector['payload'], 't=12x,v1=abc', $vector['secret'], $now];
        yield 'a v1 that is not hex' => [$vector['payload'], "t={$vector['timestamp']},v1=zz", $vector['secret'], $now];
    }

    #[DataProvider('badDeliveries')]
    public function test_a_bad_delivery_is_rejected(string $payload, ?string $header, string $secret, int $now): void
    {
        $this->expectException(WebhookSignatureException::class);
        Webhook::verify($payload, $header, $secret, now: $now);
    }

    public function test_a_tolerance_of_its_own_applies(): void
    {
        $vector = self::vector();
        $event = Webhook::verify($vector['payload'], $vector['header'], $vector['secret'], 600, $vector['timestamp'] + 500);

        $this->assertSame('event', $event['object']);
    }

    public function test_an_empty_secret_is_refused(): void
    {
        $vector = self::vector();
        $this->expectException(InvalidArgumentException::class);
        Webhook::verify($vector['payload'], $vector['header'], '', now: $vector['timestamp']);
    }

    public function test_a_signed_body_that_is_not_an_event_is_refused(): void
    {
        $vector = self::vector();
        $signature = hash_hmac('sha256', "{$vector['timestamp']}.[1]", $vector['secret']);
        $this->expectException(WebhookSignatureException::class);
        $this->expectExceptionMessage('not an event');
        Webhook::verify('[1]', "t={$vector['timestamp']},v1={$signature}", $vector['secret'], now: $vector['timestamp']);
    }

    /** @return array{payload: string, header: string, secret: string, previous_secret: string, timestamp: int} */
    private static function vector(): array
    {
        $file = file_get_contents(__DIR__.'/fixtures/webhook-signature.json');
        $vector = json_decode($file === false ? '' : $file, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($vector);
        foreach (['payload', 'header', 'secret', 'previous_secret'] as $key) {
            self::assertIsString($vector[$key] ?? null);
        }

        self::assertIsInt($vector['timestamp'] ?? null);

        /** @var array{payload: string, header: string, secret: string, previous_secret: string, timestamp: int} $vector */
        return $vector;
    }
}
