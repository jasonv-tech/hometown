<?php

// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

declare(strict_types=1);

namespace Hometown\Estimator\Tests;

use Hometown\Estimator\Exception\ConnectionException;
use Hometown\Estimator\Http\HttpRequest;
use Hometown\Estimator\Http\HttpResponse;
use Hometown\Estimator\Http\Sender;
use LogicException;

/** A sender that answers from a queue and records what it was sent. */
final class FakeSender implements Sender
{
    /** @var list<HttpRequest> */
    public array $sent = [];

    /** @var list<HttpResponse|ConnectionException> */
    private array $answers = [];

    /** @param array<string, string> $headers */
    public function answer(int $status, mixed $body = null, array $headers = []): self
    {
        $raw = match (true) {
            $body === null => '',
            is_string($body) => $body,
            default => json_encode($body, JSON_THROW_ON_ERROR),
        };
        $this->answers[] = new HttpResponse($status, array_change_key_case($headers + ['Content-Type' => 'application/json']), $raw);

        return $this;
    }

    public function fail(ConnectionException $error): self
    {
        $this->answers[] = $error;

        return $this;
    }

    public function send(HttpRequest $request): HttpResponse
    {
        $this->sent[] = $request;
        $answer = array_shift($this->answers) ?? throw new LogicException('FakeSender has no answer queued.');
        if ($answer instanceof ConnectionException) {
            throw $answer;
        }

        return $answer;
    }

    public function request(int $index): HttpRequest
    {
        return $this->sent[$index] ?? throw new LogicException("No request {$index} was sent.");
    }

    public function body(int $index): mixed
    {
        $body = $this->request($index)->body;

        return $body === null ? null : json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<string, mixed> $extra
     *
     * @return array<string, mixed>
     */
    public static function problem(string $code, int $status, array $extra = []): array
    {
        return [
            'type' => 'https://developers.wfskills.com/docs/errors/'.str_replace('_', '-', $code),
            'title' => 'Title',
            'status' => $status,
            'detail' => "Detail of {$code}.",
            'code' => $code,
            'request_id' => 'req_01JA0EXAMPLE',
        ] + $extra;
    }
}
