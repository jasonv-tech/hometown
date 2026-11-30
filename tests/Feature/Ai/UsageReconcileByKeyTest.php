<?php

declare(strict_types=1);

namespace Tests\Feature\Ai;

use App\Models\AiUsageEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The OpenAI organisation also holds other apps and test keys, so the day is compared against the app's
 * own key: with OPENAI_USAGE_API_KEY_ID set, only that key's usage is read.
 */
final class UsageReconcileByKeyTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_reads_only_the_apps_key_and_a_matching_day_is_within_the_tolerance(): void
    {
        config(['services.openai.admin_key' => 'sk-admin-test', 'services.openai.usage_api_key_id' => 'key_app']);
        AiUsageEvent::query()->create([
            'occurred_at' => '2026-10-12 15:00:00', 'purpose' => 'chat_main', 'provider' => 'openai', 'model' => 'gpt-6-sol',
            'prompt_tokens' => 1000, 'cached_tokens' => 0, 'completion_tokens' => 100, 'cost_micro_usd' => 1, 'success' => true,
        ]);
        Http::fake(['api.openai.com/v1/organization/usage/completions*' => Http::response(['data' => [['results' => [
            ['model' => 'gpt-6-sol', 'num_model_requests' => 1, 'input_tokens' => 1000, 'input_cached_tokens' => 0, 'output_tokens' => 100],
        ]]], 'has_more' => false])]);

        $this->command('ai:usage:reconcile', ['--day' => '2026-10-12'])->expectsOutputToContain('Within the tolerance.')->assertSuccessful();

        Http::assertSent(static fn (Request $request): bool => str_contains(urldecode($request->url()), 'api_key_ids=key_app'));
    }
}
