<?php

// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

declare(strict_types=1);

namespace Hometown\Estimator\Http;

use Closure;
use Hometown\Estimator\ApiVersion;
use Hometown\Estimator\Exception\ErrorDetails;
use Hometown\Estimator\Exception\ExceptionMap;
use Hometown\Estimator\Exception\HometownException;
use Hometown\Estimator\Types;
use Hometown\Estimator\Version;
use JsonException;

/**
 * Sends one operation, with the headers, retries and errors every call shares.
 *
 * @phpstan-import-type FieldError from Types
 */
final readonly class Transport
{
    private const RETRIED_STATUSES = [429, 503];

    /** @param Closure(int): void $sleep */
    public function __construct(
        private Options $options,
        private Sender $sender,
        private Closure $sleep,
    ) {}

    /** @param array{idempotency_key?: string, timeout?: float} $options */
    public function request(Operation $operation, array $options = []): mixed
    {
        $request = new HttpRequest(
            $operation->method,
            $this->url($operation),
            $this->headers($operation, $options['idempotency_key'] ?? null),
            $this->encode($operation->body),
            Checks::timeout($options['timeout'] ?? $this->options->timeout),
        );

        for ($attempt = 0; ; $attempt++) {
            $response = $this->sender->send($request);
            if ($response->status >= 200 && $response->status < 300) {
                return $this->decode($response);
            }

            $error = $this->toException($response);
            if (! $this->shouldRetry($error, $attempt)) {
                throw $error;
            }

            ($this->sleep)($error->retryAfter ?? 0);
        }
    }

    /** @param array<array-key, mixed>|null $body an empty body goes as {}, which the API reads as an object */
    private function encode(?array $body): ?string
    {
        return $body === null ? null : ($body === [] ? '{}' : json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
    }

    /** @return array<array-key, mixed>|null every answer is a JSON object, or nothing on 204 */
    private function decode(HttpResponse $response): ?array
    {
        if ($response->status === 204) {
            return null;
        }

        try {
            // Decoded twice: the first tells a JSON object from a JSON list, which become the same array.
            $object = is_object(json_decode($response->body, false, 512, JSON_THROW_ON_ERROR));
            $decoded = $object ? json_decode($response->body, true, 512, JSON_THROW_ON_ERROR) : null;
        } catch (JsonException) {
            $decoded = null;
        }

        if (! is_array($decoded)) {
            throw new HometownException($this->details($response, 'Unreadable answer', "The API answered HTTP {$response->status} with a body that is not a JSON object."));
        }

        return $decoded;
    }

    private function shouldRetry(HometownException $error, int $attempt): bool
    {
        return in_array($error->status, self::RETRIED_STATUSES, true)
            && $attempt < $this->options->maxRetries
            && $error->retryAfter !== null
            && $error->retryAfter <= $this->options->maxRetryWait;
    }

    /** @return non-empty-string */
    private function url(Operation $operation): string
    {
        $path = preg_replace_callback('/\{(\w+)\}/', static fn(array $match): string => rawurlencode(Checks::pathValue($match[1], $operation->pathParams[$match[1]] ?? '')), $operation->path);
        $query = http_build_query(array_filter($operation->query, static fn(mixed $value): bool => $value !== null), '', '&', PHP_QUERY_RFC3986);

        return $this->options->baseUrl.'/'.ltrim($path ?? '', '/').($query === '' ? '' : "?{$query}");
    }

    /** @return array<string, string> */
    private function headers(Operation $operation, ?string $idempotencyKey): array
    {
        $headers = [
            'Authorization' => "Bearer {$this->options->apiKey}",
            'Accept' => 'application/json',
            'Hometown-Version' => ApiVersion::VALUE,
            'User-Agent' => 'hometown-estimator-php/'.Version::SDK,
        ];
        if ($operation->body !== null) {
            $headers['Content-Type'] = 'application/json';
        }

        if ($operation->idempotent) {
            $headers['Idempotency-Key'] = Checks::idempotencyKey($idempotencyKey) ?? $this->uuid();
        }

        return $headers;
    }

    private function toException(HttpResponse $response): HometownException
    {
        $problem = $this->problem($response->body);
        $code = $this->stringOrNull($problem['code'] ?? null);
        $class = $code === null ? HometownException::class : (ExceptionMap::CLASSES[$code] ?? HometownException::class);

        return new $class(new ErrorDetails(
            status: $response->status,
            code: $code,
            title: $this->stringOrNull($problem['title'] ?? null) ?? "HTTP {$response->status}",
            detail: $this->stringOrNull($problem['detail'] ?? null) ?? '',
            type: $this->stringOrNull($problem['type'] ?? null),
            param: $this->stringOrNull($problem['param'] ?? null),
            errors: $this->fieldErrors($problem['errors'] ?? null),
            requestId: $this->stringOrNull($problem['request_id'] ?? null) ?? ($response->headers['x-request-id'] ?? null),
            retryAfter: $this->retryAfter($response->headers['retry-after'] ?? null),
        ));
    }

    private function details(HttpResponse $response, string $title, string $detail): ErrorDetails
    {
        return new ErrorDetails(
            status: $response->status,
            code: null,
            title: $title,
            detail: $detail,
            type: null,
            param: null,
            errors: [],
            requestId: $response->headers['x-request-id'] ?? null,
            retryAfter: null,
        );
    }

    /** @return array<array-key, mixed> */
    private function problem(string $body): array
    {
        $decoded = json_decode($body, true);

        return is_array($decoded) ? $decoded : [];
    }

    private function stringOrNull(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }

    /** @return list<FieldError> */
    private function fieldErrors(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $errors = [];
        foreach ($value as $entry) {
            if (is_array($entry)) {
                $errors[] = array_filter(
                    ['param' => $this->stringOrNull($entry['param'] ?? null), 'code' => $this->stringOrNull($entry['code'] ?? null), 'detail' => $this->stringOrNull($entry['detail'] ?? null)],
                    static fn(?string $field): bool => $field !== null,
                );
            }
        }

        return $errors;
    }

    /** Seconds from a Retry-After of either form: whole seconds, or an HTTP date such as "Wed, 21 Oct 2026 07:28:00 GMT". */
    private function retryAfter(?string $header): ?int
    {
        $header = trim($header ?? '');
        if ($header === '') {
            return null;
        }

        if (preg_match('/^[0-9]+$/', $header) === 1) {
            return (int) $header;
        }

        if (preg_match('/^[A-Za-z]{3}, /', $header) !== 1) {
            return null;
        }

        $at = strtotime($header);

        return $at === false ? null : max(0, $at - time());
    }

    private function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0F) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
