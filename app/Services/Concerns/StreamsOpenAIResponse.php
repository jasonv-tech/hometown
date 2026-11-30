<?php

declare(strict_types=1);

namespace App\Services\Concerns;

use App\Support\Typed;

trait StreamsOpenAIResponse
{
    /**
     * Parse OpenAI streaming response and reconstruct as full response format. Handles both streaming and non-streaming
     * OpenAI responses. `usage` comes from the last chunk when the request asked for it with
     * `stream_options.include_usage`; `model` from the first chunk that names it.
     *
     * @return array<string, string|mixed[]|null>
     */
    protected function parseStreamingResponse(string $streamBody): array
    {
        $fullContent = '';
        $finishReason = '';
        $model = null;
        $usage = null;
        foreach ($this->streamChunks($streamBody) as $chunk) {
            $fullContent .= Typed::string(data_get($chunk, 'choices.0.delta.content'));
            $finishReason = Typed::filled(data_get($chunk, 'choices.0.finish_reason')) ?? $finishReason;
            $model ??= Typed::filled($chunk['model'] ?? null);
            $usage = is_array($chunk['usage'] ?? null) ? $chunk['usage'] : $usage;
        }

        return [
            'model' => $model,
            'choices' => [['message' => ['content' => $fullContent], 'finish_reason' => $finishReason]],
            'usage' => $usage,
        ];
    }

    /**
     * Each `data:` chunk of the stream that is JSON, up to `[DONE]`.
     *
     * @return list<array<mixed>>
     */
    private function streamChunks(string $streamBody): array
    {
        $chunks = [];
        foreach (explode("\n", $streamBody) as $line) {
            $data = str_starts_with(trim($line), 'data: ') ? substr(trim($line), 6) : null;
            if ($data === '[DONE]') {
                break;
            }

            $decoded = $data === null ? null : json_decode($data, true);
            if (is_array($decoded)) {
                $chunks[] = $decoded;
            }
        }

        return $chunks;
    }
}
