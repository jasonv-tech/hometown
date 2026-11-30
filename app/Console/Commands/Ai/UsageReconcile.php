<?php

declare(strict_types=1);

namespace App\Console\Commands\Ai;

use App\Models\AiModelPrice;
use App\Models\AiUsageEvent;
use App\Support\Typed;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;

/**
 * Sets one day of the OpenAI tokens recorded here against what OpenAI reports for the same day. E1 closes with a week under
 * 2 %; a larger gap means a call path that does not go through the client, or rows that failed to write. More in
 * docs/internal/audit/UsageReconcile.md.
 *
 * @phpstan-type Totals array<string, array{calls: int, input: int, cached: int, output: int}>
 */
final class UsageReconcile extends Command
{
    private const float TOLERANCE_PCT = 2.0;

    protected $signature = 'ai:usage:reconcile {--day= : UTC day, YYYY-MM-DD (defaults to yesterday)}';

    protected $description = 'Compare one day of recorded OpenAI tokens with the OpenAI Usage API';

    public function handle(): int
    {
        $asked = Typed::filled($this->option('day'));
        $day = $asked !== null ? CarbonImmutable::parse($asked)->startOfDay() : CarbonImmutable::now()->subDay()->startOfDay();

        $ours = $this->ours($day);
        $this->line(sprintf('Recorded OpenAI calls on %s (UTC):', $day->toDateString()));
        $this->table(['model', 'calls', 'input', 'cached', 'output'], $this->rows($ours));

        $key = Typed::string(config('services.openai.admin_key'));
        if ($key === '') {
            $this->warn('OPENAI_ADMIN_KEY is not set: compare these totals with the Usage page of the OpenAI dashboard for the same day.');

            return self::SUCCESS;
        }

        $theirs = $this->theirs($day, $key);
        if ($theirs === null) {
            return self::FAILURE;
        }

        $input = $this->gap(array_sum(array_column($ours, 'input')), array_sum(array_column($theirs, 'input')));
        $output = $this->gap(array_sum(array_column($ours, 'output')), array_sum(array_column($theirs, 'output')));

        $this->line('OpenAI Usage API for the same day:');
        $this->table(['model', 'requests', 'input', 'cached', 'output'], $this->rows($theirs));
        $this->line(sprintf('Gap: input %+.2f %%, output %+.2f %% (tolerance %.1f %%).', $input, $output, self::TOLERANCE_PCT));

        if (abs($input) > self::TOLERANCE_PCT || abs($output) > self::TOLERANCE_PCT) {
            $this->error('Outside the tolerance: some calls are not being recorded, or recorded twice.');

            return self::FAILURE;
        }

        $this->info('Within the tolerance.');

        return self::SUCCESS;
    }

    /**
     * @param  Totals  $totals
     * @return list<list<string>>
     */
    private function rows(array $totals): array
    {
        $rows = [];
        foreach ($totals as $model => $t) {
            $rows[] = [$model, number_format($t['calls']), number_format($t['input']), number_format($t['cached']), number_format($t['output'])];
        }

        return $rows;
    }

    /** @return Totals */
    private function ours(CarbonImmutable $day): array
    {
        $totals = [];
        $events = AiUsageEvent::query()
            ->where('occurred_at', '>=', $day)
            ->where('occurred_at', '<', $day->addDay())
            ->where('provider', 'openai')
            ->where('success', true)
            ->where('purpose', '!=', 'moderation')
            ->get(['model', 'prompt_tokens', 'cached_tokens', 'completion_tokens']);
        foreach ($events as $event) {
            $totals = $this->add($totals, $this->family($event->model), 1, $event->prompt_tokens, $event->cached_tokens, $event->completion_tokens);
        }

        ksort($totals);

        return $totals;
    }

    /** @return Totals|null */
    private function theirs(CarbonImmutable $day, string $key): ?array
    {
        $url = rtrim(Config::string('services.openai.base', 'https://api.openai.com'), '/').'/v1/organization/usage/completions';
        $query = array_filter([
            'start_time' => $day->timestamp,
            'end_time' => $day->addDay()->timestamp,
            'bucket_width' => '1d',
            'group_by' => 'model',
            'project_ids' => Typed::filled(config('services.openai.usage_project_id')),
            // The organisation holds other apps and test keys; the rows here come from the app's own key alone.
            'api_key_ids' => Typed::filled(config('services.openai.usage_api_key_id')),
        ], static fn (mixed $value): bool => $value !== null);

        $totals = [];
        $page = null;
        do {
            $response = Http::withToken($key)->timeout(30)->get($url, $page !== null ? [...$query, 'page' => $page] : $query);
            if (! $response->successful()) {
                $this->error(sprintf('The Usage API answered %d.', $response->status()));

                return null;
            }

            foreach ((array) $response->json('data', []) as $bucket) {
                $totals = $this->addTheBucket($totals, $bucket);
            }

            $page = Typed::filled($response->json('next_page'));
        } while ($page !== null);

        ksort($totals);

        return $totals;
    }

    /**
     * @param  Totals  $totals
     * @return Totals
     */
    private function addTheBucket(array $totals, mixed $bucket): array
    {
        foreach ((array) data_get($bucket, 'results', []) as $result) {
            $totals = $this->add($totals, $this->family(Typed::string(data_get($result, 'model'), 'unknown')), Typed::int(data_get($result, 'num_model_requests')), Typed::int(data_get($result, 'input_tokens')), Typed::int(data_get($result, 'input_cached_tokens')), Typed::int(data_get($result, 'output_tokens')));
        }

        return $totals;
    }

    /**
     * @param  Totals  $totals
     * @return Totals
     */
    private function add(array $totals, string $model, int $calls, int $input, int $cached, int $output): array
    {
        $current = $totals[$model] ?? ['calls' => 0, 'input' => 0, 'cached' => 0, 'output' => 0];
        $totals[$model] = ['calls' => $current['calls'] + $calls, 'input' => $current['input'] + $input, 'cached' => $current['cached'] + $cached, 'output' => $current['output'] + $output];

        return $totals;
    }

    /** OpenAI reports the dated version; the name asked for is what gets recorded. */
    private function family(string $model): string
    {
        $names = AiModelPrice::namesFor($model);

        return $names !== [] ? $names[array_key_last($names)] : $model;
    }

    /** How far the recorded number is below (negative) or above OpenAI's, in percent. */
    private function gap(int $ours, int $theirs): float
    {
        if ($theirs === 0) {
            return $ours === 0 ? 0.0 : 100.0;
        }

        return ($ours - $theirs) / $theirs * 100;
    }
}
