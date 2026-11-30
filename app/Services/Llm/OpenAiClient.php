<?php

declare(strict_types=1);

namespace App\Services\Llm;

use App\Contracts\Services\AiClientContract;
use App\Exceptions\Ai\AiBudgetExceededException;
use App\Models\AiUsageEvent;
use App\Services\Ai\AiBudget;
use App\Services\Concerns\StreamsOpenAIResponse;
use App\Support\Ai\AiCall;
use App\Support\Ai\AiContext;
use App\Support\Ai\AiResponse;
use App\Support\Ai\AiUsage;
use App\Support\Typed;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Override;
use Throwable;

/** The only class that sends a request to OpenAI or DeepSeek. More in docs/internal/audit/OpenAiClient.md. */
final readonly class OpenAiClient implements AiClientContract
{
    use StreamsOpenAIResponse;

    private const array BASES = [
        'openai' => 'https://api.openai.com',
        'deepseek' => 'https://api.deepseek.com',
    ];

    public function __construct(
        private AiBudget $budget,
    ) {}

    #[Override]
    public function chat(AiCall $call): AiResponse
    {
        return $this->send($call, $this->chatPath($call->provider), $this->forModel($call));
    }

    #[Override]
    public function chatStream(AiCall $call): AiResponse
    {
        $payload = $this->forModel($call);
        $payload['stream'] = true;
        $payload['stream_options'] = ['include_usage' => true] + (array) ($payload['stream_options'] ?? []);

        return $this->send($call, $this->chatPath($call->provider), $payload, stream: true);
    }

    #[Override]
    public function responses(AiCall $call): AiResponse
    {
        // The Responses API keeps each response unless told not to; nothing here reads one back, and the
        // terms promise OpenAI keeps none of it.
        return $this->send($call, '/v1/responses', ['store' => false] + $call->payload, usage: 'responses');
    }

    #[Override]
    public function moderation(AiCall $call): AiResponse
    {
        return $this->send($call, '/v1/moderations', $call->payload, usage: 'none');
    }

    /**
     * GPT-6 reasons by default, and a reasoning call on chat/completions takes neither a temperature other than 1 nor
     * function tools: both answer 400 (checked against the API). More in docs/internal/audit/OpenAiClient.md.
     *
     * @return array<string, mixed>
     */
    private function forModel(AiCall $call): array
    {
        $payload = $call->payload;
        if ($this->provider($call->provider) !== 'openai' || ! str_starts_with(Typed::string($payload['model'] ?? ''), 'gpt-6')) {
            return $payload;
        }

        $effort = $payload['reasoning_effort']
            ?? config('ai.reasoning_effort.'.$call->purpose->value, config('ai.reasoning_effort.default', 'none'));
        $payload['reasoning_effort'] = Typed::list($payload['tools'] ?? null) !== [] ? 'none' : $effort;
        if ($payload['reasoning_effort'] !== 'none') {
            unset($payload['temperature'], $payload['top_p']);
        }

        return $payload;
    }

    /**
     * DeepSeek serves chat at the root; OpenAI under /v1.
     */
    private function chatPath(string $provider): string
    {
        return $this->provider($provider) === 'deepseek' ? '/chat/completions' : '/v1/chat/completions';
    }

    /** @return 'openai'|'deepseek' */
    private function provider(string $provider): string
    {
        return strtolower($provider) === 'deepseek' ? 'deepseek' : 'openai';
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  'chat'|'responses'|'none'  $usage  Where the answer reports its tokens.
     *
     * @throws AiBudgetExceededException before anything leaves, when the subject has no quota left
     */
    private function send(AiCall $call, string $path, array $payload, bool $stream = false, string $usage = 'chat'): AiResponse
    {
        $context = resolve(AiContext::class);
        $call = $call->withPurpose($context->resolve($call->purpose));
        $this->budget->assert($call, $context);
        $provider = $this->provider($call->provider);

        $request = $this->requestFor($call, $provider, $context);

        $url = rtrim((string) config("services.{$provider}.base", self::BASES[$provider]), '/').$path;
        $started = hrtime(true);

        try {
            $http = $request->post($url, $payload);
        } catch (Throwable $throwable) {
            AiUsageEvent::record($call, null, $this->elapsedMs($started), resolve(AiContext::class), $throwable instanceof ConnectionException ? 'connection' : 'exception');

            throw $throwable;
        }

        $latencyMs = $this->elapsedMs($started);
        $raw = (string) $http->body();

        // A streamed answer is rebuilt as a normal completion. A fake or a
        // proxy can answer a streamed request with plain JSON; it is read as is.
        $body = $stream && str_contains($raw, 'data: ') && str_contains($raw, '[DONE]')
            ? $this->parseStreamingResponse($raw)
            : json_decode($raw, true);
        $body = is_array($body) ? Typed::keyed($body) : null;

        $response = new AiResponse(
            $http->status(),
            $body,
            $raw,
            $this->usageOf($body, $usage),
            is_string($body['model'] ?? null) ? $body['model'] : null,
        );

        AiUsageEvent::record($call, $response, $latencyMs, resolve(AiContext::class));

        return $response;
    }

    private function requestFor(AiCall $call, string $provider, AiContext $context): PendingRequest
    {
        $request = Http::withToken((string) config("services.{$provider}.key", ''))
            ->asJson()
            ->withOptions(['verify' => (bool) config("services.{$provider}.verify", true)])
            ->timeout($call->timeout);

        if ($call->connectTimeout !== null) {
            $request = $request->connectTimeout($call->connectTimeout);
        }

        // OpenAI keeps this id with the request, so a call can be found in its logs from the usage row. DeepSeek does
        // not document the header.
        return $provider === 'openai' ? $request->withHeaders(['X-Client-Request-Id' => $context->traceId()]) : $request;
    }

    /**
     * @param  array<string, mixed>|null  $body
     */
    private function usageOf(?array $body, string $shape): ?AiUsage
    {
        $usage = $body['usage'] ?? null;
        if ($shape === 'none' || ! is_array($usage)) {
            return null;
        }

        return $shape === 'responses' ? AiUsage::fromResponses(Typed::keyed($usage)) : AiUsage::fromChat(Typed::keyed($usage));
    }

    private function elapsedMs(int|float $started): int
    {
        return (int) round((hrtime(true) - $started) / 1_000_000);
    }
}
