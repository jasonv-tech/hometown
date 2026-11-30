<?php

declare(strict_types=1);

namespace Tests\Feature\Ai;

use App\Models\AiModelPrice;
use App\Models\AiUsageEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\TestCase;

/**
 * The AI health page showed invented numbers: a cost of $12.47 today, five
 * "models" that do not exist and cache keys nobody ever wrote. It now shows
 * what `ai_usage_events` recorded, and says so when there is nothing.
 */
final class AiHealthShowsMeasuredDataTest extends TestCase
{
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Date::setTestNow('2026-09-23 12:00:00');
        $this->withoutVite();
    }

    #[Override]
    protected function tearDown(): void
    {
        Date::setTestNow();

        parent::tearDown();
    }

    public function test_the_page_shows_what_was_recorded(): void
    {
        $this->recordTheDay();

        $this->actingAs($this->admin())->get('/dashboard/v2/ai-health')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->component('ai-health/index', false)
                ->where('kpi.cost_today_usd', 2.5)
                ->where('kpi.cost_month_usd', 7.5)
                ->where('kpi.calls_24h', 4)
                ->where('kpi.failed_24h', 1)
                ->where('kpi.models_active', 2)
                ->where('kpi.ttfb_p50_ms', 100)
                ->where('kpi.ttfb_p95_ms', 500)
                ->where('kpi.fallback_rate', 0.25)
                ->where('kpi.cache_hit_rate', 0.25)
                ->has('models', 2)
                ->where('models.0.purpose', 'chat_main')
                ->where('models.0.calls', 3)
                ->where('models.0.status', 'degraded')
                ->where('models.1.purpose', 'scope_extractor')
                ->where('models.1.status', 'healthy')
                ->has('fallback_log', 1)
                ->where('fallback_log.0.request_id', 'req_THEFAILEDONE')
                ->where('fallback_log.0.error', 'http_429')
                ->where('missing_prices', ['deepseek/deepseek-chat'])
            );
    }

    /** "Answered by the backup model 50%" sat beside "16 of 16 calls failed": a backup call that failed answered nobody. */
    public function test_the_backup_model_answered_only_the_calls_it_answered(): void
    {
        $this->event('2026-09-23 08:00:00', 'chat_main');
        $this->event('2026-09-23 09:00:00', 'chat_main', ['success' => false, 'error_code' => 'http_500']);
        $this->event('2026-09-23 10:00:00', 'chat_main', ['provider' => 'deepseek', 'model' => 'deepseek-chat']);
        $this->event('2026-09-23 11:00:00', 'chat_main', ['provider' => 'deepseek', 'model' => 'deepseek-chat', 'success' => false, 'error_code' => 'http_503']);

        $this->actingAs($this->admin())->get('/dashboard/v2/ai-health')->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('kpi.calls_24h', 4)->where('kpi.fallback_rate', 0.25));
    }

    /** "Cost today $1.58" sat over cards for the last 24 hours that added up to $7.89. */
    public function test_the_cost_tile_counts_the_same_24_hours_as_the_cards(): void
    {
        // 10 p.m. in Mississippi the evening before, and 5 a.m. today.
        $this->event('2026-09-23 03:00:00', 'chat_main', ['cost_micro_usd' => 1_000_000]);
        $this->event('2026-09-23 10:00:00', 'chat_main', ['cost_micro_usd' => 1_000_000]);

        $this->actingAs($this->admin())->get('/dashboard/v2/ai-health')
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->where('kpi.cost_24h_usd', 2)
                ->where('models.0.cost_usd', 2)
                ->where('kpi.cost_today_usd', 1)
            );
    }

    public function test_the_last_ten_minutes_are_counted_in_calls(): void
    {
        foreach (range(1, 6) as $minute) {
            $this->event("2026-09-23 11:5{$minute}:00", 'chat_main', $minute <= 2 ? ['success' => false, 'error_code' => 'http_500'] : []);
        }

        $this->event('2026-09-23 11:40:00', 'chat_main', ['success' => false, 'error_code' => 'http_500']);

        $this->actingAs($this->admin())->get('/dashboard/v2/ai-health')->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('kpi.calls_10m', 6)->where('kpi.failed_10m', 2));
    }

    public function test_with_no_calls_the_page_says_so_instead_of_inventing_numbers(): void
    {
        $this->actingAs($this->admin())->get('/dashboard/v2/ai-health')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->component('ai-health/index', false)
                // JSON drops the fraction of 0.0; the page receives 0.
                ->where('kpi.cost_today_usd', 0)
                ->where('kpi.calls_24h', 0)
                ->where('kpi.calls_10m', 0)
                ->where('kpi.failed_10m', 0)
                ->has('models', 0)
                ->has('fallback_log', 0)
                ->where('missing_prices', [])
            );
    }

    /** A price row and a day of calls, with older ones that fall outside it. */
    private function recordTheDay(): void
    {
        AiModelPrice::create([
            'provider' => 'openai', 'model' => 'gpt-5.4-mini',
            'input_per_million_micros' => 750_000, 'cached_per_million_micros' => 75_000,
            'output_per_million_micros' => 4_500_000, 'effective_from' => '2026-09-01',
        ]);
        $this->event('2026-09-23 08:00:00', 'chat_main', ['latency_ms' => 100]);
        $this->event('2026-09-23 09:00:00', 'chat_main', ['latency_ms' => 300]);
        $this->event('2026-09-23 10:00:00', 'chat_main', [
            'latency_ms' => 50, 'success' => false, 'error_code' => 'http_429', 'trace_id' => 'req_THEFAILEDONE',
            'prompt_tokens' => 0, 'cached_tokens' => 0, 'completion_tokens' => 0, 'cost_micro_usd' => 0,
        ]);
        $this->event('2026-09-23 11:00:00', 'scope_extractor', [
            'provider' => 'deepseek', 'model' => 'deepseek-chat', 'latency_ms' => 500, 'cost_micro_usd' => 500_000,
            'error_code' => 'price_missing',
        ]);
        $this->event('2026-09-21 10:00:00', 'chat_main', ['cost_micro_usd' => 5_000_000]);
        $this->event('2026-08-30 10:00:00', 'chat_main', ['cost_micro_usd' => 9_000_000]);
    }

    private function admin(): User
    {
        return User::create([
            'first_name' => 'Ada',
            'last_name' => 'Admin',
            'email' => 'ada.admin@example.test',
            'password' => bcrypt('a long test password'),
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    /** @param  array<string, mixed>  $overrides */
    private function event(string $at, string $purpose, array $overrides = []): void
    {
        tap(new AiUsageEvent, fn (AiUsageEvent $model): bool => $model->forceFill($overrides + [
            'occurred_at' => $at,
            'purpose' => $purpose,
            'provider' => 'openai',
            'model' => 'gpt-5.4-mini',
            'prompt_tokens' => 1000,
            'cached_tokens' => 250,
            'completion_tokens' => 100,
            'cost_micro_usd' => 1_000_000,
            'latency_ms' => 100,
            'success' => true,
        ])->save());
    }
}
