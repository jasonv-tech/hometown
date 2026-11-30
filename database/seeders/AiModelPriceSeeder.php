<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AiModelPrice;
use Illuminate\Database\Seeder;

/**
 * The price of every model production calls, per million tokens, in micro-dollars ($0.40 = 400000). Copied on from
 * https://developers.openai.com/api/docs/pricing (Standard tier). More in docs/internal/audit/AiModelPriceSeeder.md.
 */
class AiModelPriceSeeder extends Seeder
{
    private const string EFFECTIVE_FROM = '2026-09-23';

    private const string SOURCE = 'https://developers.openai.com/api/docs/pricing';

    /** model => [input, cached input, output] in micro-dollars per million tokens */
    private const array OPENAI = [
        // GPT-6, what production runs.
        'gpt-6-astra' => [10_000_000, 1_000_000, 50_000_000],
        'gpt-6-sol' => [2_000_000, 200_000, 10_000_000],
        'gpt-6-luna' => [100_000, 10_000, 500_000],
        'gpt-5.4-mini' => [750_000, 75_000, 4_500_000],
        'gpt-5.4-nano' => [200_000, 20_000, 1_250_000],
        'gpt-5.2' => [1_750_000, 175_000, 14_000_000],
        'gpt-4.1-mini' => [400_000, 100_000, 1_600_000],
        'gpt-4o' => [2_500_000, 1_250_000, 10_000_000],
        'gpt-4o-mini' => [150_000, 75_000, 600_000],
        // Listed as free.
        'omni-moderation-latest' => [0, 0, 0],
    ];

    public function run(): void
    {
        foreach (self::OPENAI as $model => [$input, $cached, $output]) {
            // Not firstOrCreate: the `date` cast saves "00:00:00", which MariaDB's DATE column truncates but SQLite
            // keeps as text, so an equality on "" misses the row there and the second run hits the unique index.
            $seeded = AiModelPrice::query()
                ->where('provider', 'openai')
                ->where('model', $model)
                ->whereDate('effective_from', self::EFFECTIVE_FROM)
                ->exists();

            if ($seeded) {
                continue;
            }

            AiModelPrice::create([
                'provider' => 'openai',
                'model' => $model,
                'effective_from' => self::EFFECTIVE_FROM,
                'input_per_million_micros' => $input,
                'cached_per_million_micros' => $cached,
                'output_per_million_micros' => $output,
                'source_url' => self::SOURCE,
            ]);
        }
    }
}
