<?php

// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

declare(strict_types=1);

namespace Hometown\Estimator\Tests;

use Hometown\Estimator\Hometown;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Every operation of the contract, called through its method: verb, path, body and Idempotency-Key.
 *
 * @phpstan-type ContractOperation array{resource: string, method: string, http: string, path: string, path_params: list<string>, body: string, idempotent: bool, answers: string}
 */
final class OperationsTest extends TestCase
{
    /** @return iterable<string, array{ContractOperation}> */
    public static function operations(): iterable
    {
        $file = file_get_contents(__DIR__.'/fixtures/operations.json');
        /** @var array{operations: list<ContractOperation>} $fixture */
        $fixture = json_decode($file === false ? '' : $file, true, 512, JSON_THROW_ON_ERROR);
        foreach ($fixture['operations'] as $operation) {
            yield "{$operation['resource']}.{$operation['method']}" => [$operation];
        }
    }

    /** @param ContractOperation $operation */
    #[DataProvider('operations')]
    public function test_each_method_sends_its_verb_path_and_body(array $operation): void
    {
        $fake = (new FakeSender())->answer($operation['answers'] === 'nothing' ? 204 : 200, $operation['answers'] === 'nothing' ? null : ['object' => 'probe']);
        $args = array_map(static fn(string $name): string => "{$name}-1", $operation['path_params']);
        if ($operation['body'] !== 'none') {
            $args[] = ['probe' => true];
        }

        $resource = get_object_vars(new Hometown('hw_test_example', 'https://api.example.test/v1', sender: $fake))[$operation['resource']] ?? null;
        $this->assertIsObject($resource, "{$operation['resource']} is missing");
        $call = [$resource, $operation['method']];
        $this->assertIsCallable($call, "{$operation['resource']}.{$operation['method']} is missing");
        $call(...$args);

        $path = $operation['path'];
        foreach ($operation['path_params'] as $name) {
            $path = str_replace('{'.$name.'}', "{$name}-1", $path);
        }

        $request = $fake->request(0);
        $this->assertSame($operation['http'], $request->method);
        $this->assertSame("https://api.example.test/v1{$path}", $request->url);
        $this->assertSame($operation['body'] === 'none' ? null : ['probe' => true], $fake->body(0));
        $this->assertSame($operation['idempotent'], isset($request->headers['Idempotency-Key']));
    }

    public function test_an_optional_body_left_out_sends_nothing_and_an_empty_one_sends_an_object(): void
    {
        $fake = (new FakeSender())->answer(202, ['object' => 'redelivery'])->answer(200, ['object' => 'customer']);
        $hometown = new Hometown('hw_test_example', 'https://api.example.test/v1', sender: $fake);
        $hometown->events->redeliver('evt_1');
        $hometown->customers->update('cus_1', []);

        $this->assertNull($fake->request(0)->body);
        $this->assertArrayNotHasKey('Content-Type', $fake->request(0)->headers);
        $this->assertSame('{}', $fake->request(1)->body);
    }
}
