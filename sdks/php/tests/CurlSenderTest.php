<?php

// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

declare(strict_types=1);

namespace Hometown\Estimator\Tests;

use Hometown\Estimator\Exception\ConnectionException;
use Hometown\Estimator\Http\CurlSender;
use Hometown\Estimator\Http\HttpRequest;
use PHPUnit\Framework\Attributes\AfterClass;
use PHPUnit\Framework\Attributes\BeforeClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** CurlSender against a real local server: answers, errors, redirects not followed, and failures. */
final class CurlSenderTest extends TestCase
{
    /** @var resource|null */
    private static $server;

    private static string $base = '';

    #[BeforeClass]
    public static function startServer(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        if ($socket === false) {
            throw new RuntimeException('No free port.');
        }

        $name = (string) stream_socket_get_name($socket, false);
        fclose($socket);
        self::$base = "http://{$name}";
        $process = proc_open([PHP_BINARY, '-S', $name, __DIR__.'/server/router.php'], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
        if (! is_resource($process)) {
            throw new RuntimeException('The local server did not start.');
        }

        self::$server = $process;
        for ($i = 0; $i < 50 && @file_get_contents(self::$base.'/ok') === false; $i++) {
            usleep(100_000);
        }

        if (@file_get_contents(self::$base.'/ok') === false) {
            throw new RuntimeException('The local server never answered on '.self::$base.'.');
        }
    }

    #[AfterClass]
    public static function stopServer(): void
    {
        if (is_resource(self::$server)) {
            proc_terminate(self::$server);
            proc_close(self::$server);
        }
    }

    public function test_an_answer_comes_back_with_its_status_body_and_lower_case_headers(): void
    {
        $response = (new CurlSender())->send(new HttpRequest('POST', self::$base.'/echo', ['Authorization' => 'Bearer k', 'Content-Type' => 'application/json'], '{"a":1}', 5.0));

        $this->assertSame(200, $response->status);
        $this->assertSame('req_local', $response->headers['x-request-id'] ?? null);
        $this->assertSame(['method' => 'POST', 'authorization' => 'Bearer k', 'expect' => null, 'body' => '{"a":1}'], json_decode($response->body, true));
    }

    public function test_an_error_status_is_an_answer_too(): void
    {
        $response = (new CurlSender())->send(new HttpRequest('GET', self::$base.'/error', [], null, 5.0));

        $this->assertSame(402, $response->status);
    }

    public function test_a_redirect_is_not_followed(): void
    {
        $response = (new CurlSender())->send(new HttpRequest('GET', self::$base.'/moved', ['Authorization' => 'Bearer k'], null, 5.0));

        $this->assertSame(302, $response->status);
    }

    public function test_a_refused_connection_is_a_connection_exception(): void
    {
        $this->expectException(ConnectionException::class);
        $this->expectExceptionMessage('failed');
        (new CurlSender())->send(new HttpRequest('GET', 'http://127.0.0.1:9/ok', [], null, 2.0));
    }
}
