<?php

declare(strict_types=1);

namespace Tests\Feature\Ai;

use App\Enums\AiPurpose;
use App\Services\Llm\OpenAiClient;
use App\Support\Ai\AiCall;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** The Responses API stores each response by default; the API Terms promise OpenAI keeps nothing, so every call says store false. */
final class ResponsesAreNotStoredTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_responses_call_asks_openai_not_to_store_it(): void
    {
        config(['services.openai.key' => 'sk-test']);
        Http::fake(['api.openai.com/*' => Http::response(['id' => 'resp_1', 'output' => [], 'usage' => ['input_tokens' => 1, 'output_tokens' => 1]])]);

        resolve(OpenAiClient::class)->responses(new AiCall(AiPurpose::Parse, ['model' => 'gpt-6-luna', 'input' => 'hello', 'store' => true]));

        Http::assertSent(static fn (Request $request): bool => str_ends_with($request->url(), '/v1/responses') && $request['store'] === false);
    }
}
