<?php

// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

declare(strict_types=1);

namespace Hometown\Estimator\Tests\Contract;

use Hometown\Estimator\Exception\ExceptionMap;
use Hometown\Estimator\Exception\HometownException;
use Hometown\Estimator\Exception\NotFoundException;
use Hometown\Estimator\Hometown;
use Hometown\Estimator\Types;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Every sandbox: entry against a real API with a test key. The sandbox never calls the model, so it
 * costs nothing. Set HOMETOWN_BASE_URL and HOMETOWN_API_KEY to run it.
 *
 * @phpstan-type SandboxCase array{entry: string, status?: string, finishes_as?: string, error?: string, http?: int, retry_after?: int}
 * @phpstan-import-type Estimate from Types
 */
final class SandboxTest extends TestCase
{
    /** @return iterable<string, array{SandboxCase}> */
    public static function cases(): iterable
    {
        $file = file_get_contents(__DIR__.'/../fixtures/sandbox-cases.json');
        /** @var array{cases: list<SandboxCase>} $fixture */
        $fixture = json_decode($file === false ? '' : $file, true, 512, JSON_THROW_ON_ERROR);
        foreach ($fixture['cases'] as $case) {
            yield "sandbox:{$case['entry']}" => [$case];
        }
    }

    /** @param SandboxCase $case */
    #[DataProvider('cases')]
    public function test_sandbox_entry(array $case): void
    {
        $hometown = $this->hometown();
        $text = "sandbox:{$case['entry']}";
        if (isset($case['error'])) {
            try {
                $hometown->estimates->create(['input' => ['text' => $text]]);
                self::fail("{$text} did not throw.");
            } catch (HometownException $error) {
                $this->assertSame($error::class, ExceptionMap::CLASSES[$case['error']] ?? null);
                $this->assertSame($case['http'] ?? null, $error->status);
                $this->assertStringStartsWith('req_', $error->requestId ?? '');
                $this->assertSame($case['retry_after'] ?? null, $error->retryAfter);
            }

            return;
        }

        $estimate = $hometown->estimates->create(['input' => ['text' => $text]]);
        $this->assertSame(['estimate', 'test', $case['status'] ?? null], [$estimate['object'], $estimate['environment'], $estimate['status']]);
        if (isset($case['finishes_as'])) {
            $this->assertSame($case['finishes_as'], $this->finished($hometown, $estimate)['status']);
        }
    }

    public function test_lists_reads_and_deletes_what_it_created(): void
    {
        $hometown = $this->hometown();
        $created = $hometown->estimates->create(['input' => ['text' => 'sandbox:priced']]);
        $ids = array_column($hometown->estimates->list(limit: 5)['data'] ?? [], 'id');

        $this->assertContains($created['id'], $ids);
        $this->assertSame($created['id'], $hometown->estimates->retrieve($created['id'])['id']);
        $hometown->estimates->delete($created['id']);
        $this->expectException(NotFoundException::class);
        $hometown->estimates->retrieve($created['id']);
    }

    private function hometown(): Hometown
    {
        $baseUrl = getenv('HOMETOWN_BASE_URL');
        $apiKey = getenv('HOMETOWN_API_KEY');
        if (! is_string($baseUrl) || ! is_string($apiKey) || $baseUrl === '' || $apiKey === '') {
            self::markTestSkipped('Needs HOMETOWN_BASE_URL and HOMETOWN_API_KEY.');
        }

        return new Hometown($apiKey, $baseUrl, maxRetries: 0);
    }

    /**
     * @param Estimate $estimate
     *
     * @return Estimate
     */
    private function finished(Hometown $hometown, array $estimate): array
    {
        for ($i = 0; $i < 60 && $estimate['status'] === 'processing'; $i++) {
            usleep(500_000);
            $estimate = $hometown->estimates->retrieve($estimate['id']);
        }

        return $estimate;
    }
}
