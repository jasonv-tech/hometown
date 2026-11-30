<?php

// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

declare(strict_types=1);

namespace Hometown\Estimator\Tests;

use Hometown\Estimator\Exception\ExceptionMap;
use Hometown\Estimator\Exception\HometownException;
use Hometown\Estimator\Hometown;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class ExceptionsTest extends TestCase
{
    /** @return iterable<string, array{string, int}> */
    public static function catalog(): iterable
    {
        $file = file_get_contents(__DIR__.'/fixtures/error-catalog.json');
        $catalog = json_decode($file === false ? '' : $file, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($catalog);
        self::assertIsArray($catalog['errors'] ?? null);
        foreach ($catalog['errors'] as $entry) {
            self::assertIsArray($entry);
            self::assertIsString($entry['code'] ?? null);
            self::assertIsInt($entry['status'] ?? null);

            yield $entry['code'] => [$entry['code'], $entry['status']];
        }
    }

    #[DataProvider('catalog')]
    public function test_each_code_throws_its_own_class_with_the_request_id(string $code, int $status): void
    {
        $error = $this->errorFor($status, FakeSender::problem($code, $status, ['param' => 'input.text']));

        $this->assertSame($error::class, ExceptionMap::CLASSES[$code] ?? null);
        $this->assertSame(str_replace('_', '', ucwords($code, '_')).'Exception', (new ReflectionClass($error))->getShortName());
        $this->assertSame([$code, $status, 'req_01JA0EXAMPLE', 'input.text'], [$error->errorCode, $error->status, $error->requestId, $error->param]);
        $this->assertSame("Title: Detail of {$code}.", $error->getMessage());
        $this->assertSame(['Title', "Detail of {$code}.", 'https://developers.wfskills.com/docs/errors/'.str_replace('_', '-', $code)], [$error->title, $error->detail, $error->type]);
    }

    public function test_the_classes_match_the_catalog(): void
    {
        $codes = array_keys(iterator_to_array(self::catalog()));
        $mapped = array_keys(ExceptionMap::CLASSES);
        sort($codes);
        sort($mapped);

        $this->assertSame($codes, $mapped);
    }

    public function test_an_unknown_code_is_a_plain_hometown_exception(): void
    {
        $error = $this->errorFor(418, FakeSender::problem('brand_new_code', 418));

        $this->assertSame(HometownException::class, $error::class);
        $this->assertSame('brand_new_code', $error->errorCode);
    }

    public function test_a_body_that_is_not_a_problem_takes_the_request_id_from_the_header(): void
    {
        $error = $this->errorFor(502, '<html>Bad gateway</html>', ['X-Request-Id' => 'req_from_header']);

        $this->assertSame([null, 'HTTP 502', 'req_from_header'], [$error->errorCode, $error->title, $error->requestId]);
    }

    public function test_validation_failed_lists_the_fields(): void
    {
        $errors = [['param' => 'input.text', 'code' => 'required', 'detail' => 'Send input.text.']];
        $error = $this->errorFor(422, FakeSender::problem('validation_failed', 422, ['errors' => $errors]));

        $this->assertSame($errors, $error->errors);
    }

    /** @param array<string, string> $headers */
    private function errorFor(int $status, mixed $body, array $headers = []): HometownException
    {
        $fake = (new FakeSender())->answer($status, $body, $headers);
        try {
            (new Hometown('hw_test_example', 'https://api.example.test/v1', 0, sender: $fake))->balance->retrieve();
        } catch (HometownException $hometownException) {
            return $hometownException;
        }

        self::fail('Nothing was thrown.');
    }
}
