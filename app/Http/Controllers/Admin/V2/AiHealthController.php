<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Enums\AiPurpose;
use App\Http\Controllers\Controller;
use App\Models\AiModelPrice;
use App\Models\AiUsageEvent;
use App\Support\Timezone;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use stdClass;

/**
 * What the calls to the model cost and how they behaved, read from `ai_usage_events`. Until E1 this page rendered
 * constants (a cost of $12.47 today, five features that do not exist); every number now comes from a row. The props
 * keep the names the page already reads. More in docs/internal/audit/AiHealthController.md.
 */
final class AiHealthController extends Controller
{
    /** Response-time percentiles are read from at most this many recent calls; every count and sum covers them all. */
    private const int LATENCY_SAMPLE = 5_000;

    public function index(): Response
    {
        $now = CarbonImmutable::now();

        // One row per purpose over the whole 24 hours, summed by the database.
        $byPurpose = $this->day($now)->toBase()
            ->groupBy('purpose')
            ->get([
                'purpose',
                DB::raw('COUNT(*) as calls'),
                DB::raw('SUM(CASE WHEN success = 0 THEN 1 ELSE 0 END) as failed'),
                DB::raw('COALESCE(SUM(cost_micro_usd), 0) as cost'),
                DB::raw('COALESCE(SUM(prompt_tokens), 0) as prompt_tokens'),
                DB::raw('COALESCE(SUM(cached_tokens), 0) as cached_tokens'),
                DB::raw('MAX(occurred_at) as last_called_at'),
            ]);

        $sample = $this->day($now)
            ->latest('occurred_at')
            ->limit(self::LATENCY_SAMPLE)
            ->get(['purpose', 'provider', 'model', 'success', 'latency_ms']);

        return Inertia::render('ai-health/index', [
            'kpi' => $this->kpi($byPurpose, $sample, $now),
            'models' => $this->perPurpose($byPurpose, $sample),
            'fallback_log' => $this->failures(),
            'cache' => $this->cache($byPurpose),
            'missing_prices' => $this->missingPrices($now),
        ]);
    }

    /** @return Builder<AiUsageEvent> the calls of the last 24 hours */
    private function day(CarbonImmutable $now): Builder
    {
        return AiUsageEvent::query()->where('occurred_at', '>=', $now->subDay());
    }

    /**
     * The figures across the top of the page.
     *
     * @param  Collection<int, stdClass>  $byPurpose
     * @param  EloquentCollection<int, AiUsageEvent>  $sample
     * @return array<string, int|float>
     */
    private function kpi(Collection $byPurpose, EloquentCollection $sample, CarbonImmutable $now): array
    {
        $calls = $this->total($byPurpose, 'calls');
        [$p50, $p95] = $this->percentiles($this->latencies($sample));

        $lastTenMinutes = AiUsageEvent::query()->where('occurred_at', '>=', $now->subMinutes(10));
        $callsTen = (clone $lastTenMinutes)->count();
        $failedTen = (clone $lastTenMinutes)->where('success', false)->count();
        // Today and this month where the business is.
        $local = $now->setTimezone(Timezone::BUSINESS);

        return [
            'models_active' => $this->day($now)->toBase()->distinct()->count(DB::raw("CONCAT(provider, '/', model)")),
            'calls_24h' => $calls,
            'failed_24h' => $this->total($byPurpose, 'failed'),
            'ttfb_p50_ms' => $p50,
            'ttfb_p95_ms' => $p95,
            // The same 24 hours as the cards below it; since midnight and this month go under it.
            'cost_24h_usd' => $this->usd($this->number($this->day($now)->sum('cost_micro_usd'))),
            'cost_today_usd' => $this->usd($this->number(AiUsageEvent::query()->where('occurred_at', '>=', $local->startOfDay()->utc())->sum('cost_micro_usd'))),
            'cost_month_usd' => $this->usd($this->number(AiUsageEvent::query()->where('occurred_at', '>=', $local->startOfMonth()->utc())->sum('cost_micro_usd'))),
            'cache_hit_rate' => $this->share($this->total($byPurpose, 'cached_tokens'), $this->total($byPurpose, 'prompt_tokens')),
            // Answered by the backup: a call to it that failed answered nobody.
            'fallback_rate' => $this->share($this->day($now)->where('provider', 'deepseek')->where('success', true)->count(), $calls),
            'calls_10m' => $callsTen,
            'failed_10m' => $failedTen,
        ];
    }

    /**
     * One card per purpose, busiest first.
     *
     * @param  Collection<int, stdClass>  $byPurpose
     * @param  EloquentCollection<int, AiUsageEvent>  $sample
     * @return list<array<string, mixed>>
     */
    private function perPurpose(Collection $byPurpose, EloquentCollection $sample): array
    {
        return array_values($byPurpose
            ->map(function (stdClass $row) use ($sample): array {
                $purpose = $this->text($row->purpose);
                $calls = $this->number($row->calls);
                $failed = $this->number($row->failed);
                $failShare = $failed / max(1, $calls);

                return [
                    'purpose' => $purpose,
                    'feature' => AiPurpose::tryFrom($purpose)?->label() ?? $purpose,
                    'status' => $failShare >= 0.5 ? 'down' : ($failShare >= 0.05 ? 'degraded' : 'healthy'),
                    'calls' => $calls,
                    'failed' => $failed,
                    'latency_ms' => $this->percentiles($this->latencies($sample->where('purpose', $purpose)))[0],
                    'cost_usd' => $this->usd($this->number($row->cost)),
                    'last_called_at' => $this->when($row->last_called_at),
                ];
            })
            ->sortBy([['calls', 'desc'], ['purpose', 'asc']])
            ->all());
    }

    /**
     * @return list<array<string, string|null>>
     */
    private function failures(): array
    {
        return array_values(AiUsageEvent::query()
            ->where('success', false)
            ->latest('occurred_at')
            ->limit(20)
            ->get(['id', 'occurred_at', 'purpose', 'provider', 'model', 'error_code', 'trace_id'])
            ->map(fn (AiUsageEvent $e): array => [
                'id' => (string) $e->id,
                'timestamp' => $e->occurred_at?->toIso8601String(),
                'model' => $e->provider.'/'.$e->model,
                'purpose' => $e->purpose,
                'error' => $e->error_code ?? '',
                'request_id' => $e->trace_id,
            ])
            ->all());
    }

    /**
     * The provider's prompt cache, per purpose: which features reuse the most.
     *
     * @param  Collection<int, stdClass>  $byPurpose
     * @return array<string, mixed>
     */
    private function cache(Collection $byPurpose): array
    {
        $cached = $this->total($byPurpose, 'cached_tokens');
        $prompt = $this->total($byPurpose, 'prompt_tokens');

        return [
            'hit_rate' => $this->share($cached, $prompt),
            'miss_rate' => $prompt > 0 ? round(1 - $cached / $prompt, 4) : 0.0,
            'total_hits' => $cached,
            'total_misses' => max(0, $prompt - $cached),
            // There is no response cache of ours to measure: the section shows
            // the provider's prompt cache, and hides the memory gauge.
            'memory_usage_mb' => 0.0,
            'memory_limit_mb' => 0.0,
            'top_cached_keys' => $byPurpose
                ->map(fn (stdClass $row): array => [
                    'key' => $this->text($row->purpose),
                    // The panel names the purpose ("Chat replies"), not its key (chat_main).
                    'label' => AiPurpose::tryFrom($this->text($row->purpose))?->label() ?? $this->text($row->purpose),
                    'hits' => $this->number($row->cached_tokens),
                    'last_hit_at' => $this->when($row->last_called_at),
                ])
                ->filter(fn (array $row): bool => $row['hits'] > 0)
                ->sortByDesc('hits')
                ->take(5)
                ->values()
                ->all(),
        ];
    }

    /** @return list<string> */
    private function missingPrices(CarbonImmutable $now): array
    {
        return array_values($this->day($now)
            ->where('success', true)
            ->distinct()
            ->get(['provider', 'model'])
            ->map(fn (AiUsageEvent $e): array => [$e->provider, $e->model])
            ->reject(fn (array $pair): bool => AiModelPrice::inEffect($pair[0], $pair[1], $now) instanceof AiModelPrice)
            ->map(fn (array $pair): string => implode('/', $pair))
            ->sort()
            ->all());
    }

    /**
     * Nearest-rank p50 and p95, in milliseconds.
     *
     * @param  array<int, int>  $latencies
     * @return array{0: int, 1: int}
     */
    private function percentiles(array $latencies): array
    {
        if ($latencies === []) {
            return [0, 0];
        }

        sort($latencies);
        $rank = static fn (float $p): int => $latencies[max(0, (int) ceil($p * count($latencies)) - 1)] ?? 0;

        return [$rank(0.50), $rank(0.95)];
    }

    /**
     * @param  EloquentCollection<int, AiUsageEvent>  $calls
     * @return list<int>
     */
    private function latencies(EloquentCollection $calls): array
    {
        return array_values(array_filter(array_map(static fn (AiUsageEvent $call): ?int => $call->latency_ms, $calls->all()), static fn (?int $ms): bool => $ms !== null));
    }

    /** @param Collection<int, stdClass> $rows */
    private function total(Collection $rows, string $column): int
    {
        return array_sum(array_map(fn (stdClass $row): int => $this->number($row->{$column} ?? 0), $rows->all()));
    }

    private function number(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }

    private function text(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }

    private function when(mixed $at): ?string
    {
        return is_string($at) && $at !== '' ? CarbonImmutable::parse($at)->toIso8601String() : null;
    }

    private function usd(int $micros): float
    {
        return round($micros / 1_000_000, 2);
    }

    private function share(int $part, int $whole): float
    {
        return $whole > 0 ? round($part / $whole, 4) : 0.0;
    }
}
