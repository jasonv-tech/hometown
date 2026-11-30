<?php

declare(strict_types=1);

namespace App\Support\Ai;

use App\Support\Typed;

/**
 * Tokens the provider says a call used. `cachedTokens` is part of
 * `promptTokens`, not in addition to it: the provider bills it at its own,
 * lower price.
 */
final readonly class AiUsage
{
    public function __construct(
        public int $promptTokens,
        public int $cachedTokens,
        public int $completionTokens,
    ) {}

    /**
     * Chat completions, from OpenAI or DeepSeek. DeepSeek reports the cached
     * part as `prompt_cache_hit_tokens`.
     *
     * @param  array<string, mixed>  $usage
     */
    public static function fromChat(array $usage): self
    {
        return new self(
            Typed::int($usage['prompt_tokens'] ?? 0),
            Typed::int(data_get($usage, 'prompt_tokens_details.cached_tokens') ?? $usage['prompt_cache_hit_tokens'] ?? 0),
            Typed::int($usage['completion_tokens'] ?? 0),
        );
    }

    /**
     * The Responses API names the same numbers input and output.
     *
     * @param  array<string, mixed>  $usage
     */
    public static function fromResponses(array $usage): self
    {
        return new self(
            Typed::int($usage['input_tokens'] ?? 0),
            Typed::int(data_get($usage, 'input_tokens_details.cached_tokens') ?? 0),
            Typed::int($usage['output_tokens'] ?? 0),
        );
    }
}
