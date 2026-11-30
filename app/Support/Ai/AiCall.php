<?php

declare(strict_types=1);

namespace App\Support\Ai;

use App\Enums\AiPurpose;
use App\Support\Typed;

/**
 * One request to the model, as the caller builds it today: the same payload,
 * the same timeouts, plus the purpose it is counted under.
 */
final readonly class AiCall
{
    /**
     * @param  array<string, mixed>  $payload  The body sent to the provider, unchanged.
     * @param  'openai'|'deepseek'  $provider
     * @param  int|null  $connectTimeout  Null keeps the HTTP client's default.
     */
    public function __construct(
        public AiPurpose $purpose,
        public array $payload,
        public string $provider = 'openai',
        public int $timeout = 25,
        public ?int $connectTimeout = null,
    ) {}

    /**
     * The provider a configured name means: DeepSeek by that name, OpenAI for anything else.
     *
     * @return 'openai'|'deepseek'
     */
    public static function provider(string $name): string
    {
        return strtolower($name) === 'deepseek' ? 'deepseek' : 'openai';
    }

    public function model(): string
    {
        return Typed::string($this->payload['model'] ?? '');
    }

    public function withPurpose(AiPurpose $purpose): self
    {
        return new self($purpose, $this->payload, $this->provider, $this->timeout, $this->connectTimeout);
    }
}
