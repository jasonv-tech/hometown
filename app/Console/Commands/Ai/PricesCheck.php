<?php

declare(strict_types=1);

namespace App\Console\Commands\Ai;

use App\Models\AiModelPrice;
use App\Models\AiUsageEvent;
use App\Support\Typed;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Names every model that answered calls yesterday and has no price, because those calls were recorded at zero. Someone
 * changed OPENAI_MODEL, or the code started asking for a new one; either way the fix is a row in `ai_model_prices`.
 * Scheduled at 08:00 UTC; exits 1 when something is missing.
 */
final class PricesCheck extends Command
{
    protected $signature = 'ai:prices:check {--day= : UTC day to check, YYYY-MM-DD (defaults to yesterday)}';

    protected $description = 'List the models called on a day that have no price in ai_model_prices';

    public function handle(): int
    {
        $day = ($this->option('day') ?? '') !== ''
            ? CarbonImmutable::parse((string) $this->option('day'))->startOfDay()
            : CarbonImmutable::now()->subDay()->startOfDay();

        $used = AiUsageEvent::query()
            ->where('occurred_at', '>=', $day)
            ->where('occurred_at', '<', $day->addDay())
            ->where('success', true)
            ->selectRaw('provider, model, COUNT(*) as calls')
            ->groupBy('provider', 'model')
            ->get();

        $missing = $used
            ->reject(fn (AiUsageEvent $row): bool => AiModelPrice::inEffect($row->provider, $row->model, $day) instanceof AiModelPrice)
            ->map(fn (AiUsageEvent $row): array => [$row->provider, $row->model, Typed::int($row->getAttribute('calls'))])
            ->values();

        if ($missing->isEmpty()) {
            $this->info(sprintf('%s: all %d model(s) called have a price.', $day->toDateString(), $used->count()));

            return self::SUCCESS;
        }

        $this->error(sprintf('%s: %d model(s) were called with no price; those calls cost 0 in the table.', $day->toDateString(), $missing->count()));
        $this->table(['provider', 'model', 'calls'], $missing->all());
        Log::warning('[ai_usage] Models called without a price', [
            'day' => $day->toDateString(),
            'models' => $missing->map(fn (array $m): string => $m[0].'/'.$m[1])->all(),
        ]);

        return self::FAILURE;
    }
}
