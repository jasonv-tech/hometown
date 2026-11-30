<?php

declare(strict_types=1);

namespace App\Contracts\Services;

use App\Support\Ai\AiCall;
use App\Support\Ai\AiResponse;
use Illuminate\Http\Client\ConnectionException;

/**
 * The only way to reach OpenAI or DeepSeek. Each method sends the payload of the call unchanged, records one row in
 * `ai_usage_events` (the failed calls too) and returns the provider's answer, whatever its status. `LlmClientContract`
 * stays as the high-level contract of `OpenAIService`; this one sits below it and below every other caller.
 */
interface AiClientContract
{
    /**
     * POST {base}/v1/chat/completions for OpenAI, {base}/chat/completions for DeepSeek.
     *
     * @throws ConnectionException
     */
    public function chat(AiCall $call): AiResponse;

    /**
     * Same endpoint with `stream: true` and `stream_options.include_usage`, so
     * the last chunk says how many tokens the turn used. The answer is rebuilt
     * as a normal completion.
     *
     * @throws ConnectionException
     */
    public function chatStream(AiCall $call): AiResponse;

    /**
     * POST {base}/v1/responses (web search). OpenAI only.
     *
     * @throws ConnectionException
     */
    public function responses(AiCall $call): AiResponse;

    /**
     * POST {base}/v1/moderations. The provider reports no tokens for it.
     *
     * @throws ConnectionException
     */
    public function moderation(AiCall $call): AiResponse;
}
