<?php

declare(strict_types=1);

namespace Tests\Feature\Ai;

use App\Enums\AiPurpose;
use App\Models\AiModelPrice;
use App\Models\AiUsageEvent;
use App\Models\ChatThread;
use App\Models\User;
use App\Support\Ai\AiCall;
use App\Support\Ai\AiContext;
use App\Support\Ai\AiResponse;
use App\Support\Ai\AiUsage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Schema;
use Override;
use Tests\TestCase;

/**
 * The cost of a call is computed when it is written, with the price that was in effect that day, so a later price
 * change never rewrites what a day cost. The credit of E2 and the margin of E3 are read from this column. More in
 * docs/internal/audit/AiUsageEventRecordsEachCallTest.md.
 */
final class AiUsageEventRecordsEachCallTest extends TestCase
{
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Date::setTestNow('2026-09-23 12:00:00');
    }

    #[Override]
    protected function tearDown(): void
    {
        Date::setTestNow();

        parent::tearDown();
    }

    public function test_the_cost_uses_the_price_in_effect_and_prices_cached_tokens_apart(): void
    {
        $this->price('gpt-4.1-mini', '2026-01-01', 800_000, 200_000, 3_200_000);
        $this->price('gpt-4.1-mini', '2026-09-01', 400_000, 100_000, 1_600_000);
        $this->price('gpt-4.1-mini', '2027-01-01', 1, 1, 1);

        $this->record('gpt-4.1-mini', new AiUsage(promptTokens: 1200, cachedTokens: 200, completionTokens: 300));

        // 1,000 fresh input x 0.40 + 200 cached x 0.10 + 300 output x 1.60, per million.
        $row = AiUsageEvent::sole();
        $this->assertSame(900, $row->cost_micro_usd);
        $this->assertSame(850, $row->latency_ms);
        $this->assertNull($row->error_code);
    }

    public function test_a_dated_model_name_is_priced_by_its_family(): void
    {
        $this->price('gpt-4.1-mini', '2026-09-01', 400_000, 100_000, 1_600_000);

        $this->record('gpt-4.1-mini-2025-04-14', new AiUsage(promptTokens: 1000, cachedTokens: 0, completionTokens: 0));

        $this->assertSame(400, AiUsageEvent::sole()->cost_micro_usd);
    }

    public function test_a_model_without_a_price_is_recorded_at_zero_and_flagged(): void
    {
        $this->record('gpt-9-preview', new AiUsage(promptTokens: 500, cachedTokens: 0, completionTokens: 50));

        $row = AiUsageEvent::sole();
        $this->assertSame(0, $row->cost_micro_usd);
        $this->assertSame('price_missing', $row->error_code);
        $this->assertTrue($row->success);
        $this->assertSame(500, $row->prompt_tokens);
    }

    public function test_a_failed_call_keeps_its_own_error_and_costs_nothing(): void
    {
        $this->price('gpt-4.1-mini', '2026-09-01', 400_000, 100_000, 1_600_000);

        $this->record('gpt-4.1-mini', null, 500);

        $row = AiUsageEvent::sole();
        $this->assertFalse($row->success);
        $this->assertSame('http_500', $row->error_code);
        $this->assertSame(0, $row->cost_micro_usd);
    }

    public function test_the_row_carries_who_and_what_caused_it_but_never_the_text(): void
    {
        $user = User::create([
            'first_name' => 'Dana',
            'last_name' => 'Row',
            'email' => 'dana.row@example.test',
            'password' => bcrypt('a long test password'),
            'is_active' => true,
        ]);
        $thread = ChatThread::create(['origin_type' => 'sms', 'is_ai_chat' => true, 'is_ai_active' => true]);

        $context = resolve(AiContext::class);
        $context->setTraceId('req_ROWTRACE');
        $context->setUserId($user->id);
        $context->setChatThreadId($thread->id);

        AiUsageEvent::record(
            new AiCall(AiPurpose::ChatMain, ['model' => 'gpt-4.1-mini', 'messages' => [['role' => 'user', 'content' => 'my address is 12 Oak St']]]),
            new AiResponse(200, [], '', new AiUsage(10, 0, 5), 'gpt-4.1-mini'),
            100,
            $context,
        );

        $row = AiUsageEvent::sole();
        $this->assertSame('req_ROWTRACE', $row->trace_id);
        $this->assertSame($user->id, $row->user_id);
        $this->assertSame($thread->id, $row->chat_thread_id);
        $this->assertSame(64, strlen((string) $row->request_hash));
        $this->assertStringNotContainsString('Oak', (string) json_encode($row->getAttributes()));
    }

    public function test_recording_never_breaks_the_call_it_measures(): void
    {
        Schema::drop('ai_usage_events');

        $this->record('gpt-4.1-mini', new AiUsage(10, 0, 5));

        $this->assertFalse(Schema::hasTable('ai_usage_events'));
    }

    private function price(string $model, string $from, int $input, int $cached, int $output): void
    {
        AiModelPrice::create([
            'provider' => 'openai',
            'model' => $model,
            'input_per_million_micros' => $input,
            'cached_per_million_micros' => $cached,
            'output_per_million_micros' => $output,
            'effective_from' => $from,
        ]);
    }

    private function record(string $model, ?AiUsage $usage, int $status = 200): void
    {
        AiUsageEvent::record(
            new AiCall(AiPurpose::ScopeExtractor, ['model' => $model, 'messages' => []]),
            new AiResponse($status, [], '', $usage, $model.'-2025-04-14'),
            850,
            resolve(AiContext::class),
        );
    }
}
