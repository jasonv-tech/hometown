<?php

declare(strict_types=1);

namespace App\Support\Ai;

/**
 * What the provider answered, in the shape callers already read. A streamed
 * answer is rebuilt as `choices.0.message.content`, so the caller cannot tell
 * the two apart. A non-2xx answer is returned, not thrown, as before.
 */
final readonly class AiResponse
{
    /**
     * @param  array<string, mixed>|null  $body  Null when the answer was not JSON, as `Response::json()` returns.
     * @param  string  $raw  The body as received (the event stream when streamed).
     * @param  string|null  $model  The version the provider says served the call.
     */
    public function __construct(
        private int $status,
        private ?array $body,
        private string $raw,
        public ?AiUsage $usage,
        public ?string $model,
    ) {}

    public function status(): int
    {
        return $this->status;
    }

    public function ok(): bool
    {
        return $this->status === 200;
    }

    public function successful(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }

    public function failed(): bool
    {
        return ! $this->successful();
    }

    public function json(?string $key = null, mixed $default = null): mixed
    {
        return $key === null ? $this->body : data_get($this->body, $key, $default);
    }

    public function body(): string
    {
        return $this->raw;
    }
}
