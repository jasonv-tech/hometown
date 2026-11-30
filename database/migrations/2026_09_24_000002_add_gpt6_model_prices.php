<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Production moves to GPT-6 (Sol for the chat, the extractor and photos; Luna for receipts, typed jobs and the image
 * moderation judge). Without a price row every call would be measured at $0. Prices from
 * https://developers.openai.com/api/docs/pricing, in micro-dollars per million tokens: input, cached input, output.
 */
return new class extends Migration
{
    private const array PRICES = [
        'gpt-6-astra' => [10_000_000, 1_000_000, 50_000_000],
        'gpt-6-sol' => [2_000_000, 200_000, 10_000_000],
        'gpt-6-luna' => [100_000, 10_000, 500_000],
    ];

    public function up(): void
    {
        foreach (self::PRICES as $model => [$input, $cached, $output]) {
            $exists = DB::table('ai_model_prices')->where('provider', 'openai')->where('model', $model)
                ->whereDate('effective_from', '2026-09-23')->exists();
            if (! $exists) {
                DB::table('ai_model_prices')->insert([
                    'provider' => 'openai',
                    'model' => $model,
                    'input_per_million_micros' => $input,
                    'cached_per_million_micros' => $cached,
                    'output_per_million_micros' => $output,
                    'effective_from' => '2026-09-23',
                    'source_url' => 'https://developers.openai.com/api/docs/pricing',
                    'created_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('ai_model_prices')->where('provider', 'openai')->whereIn('model', array_keys(self::PRICES))
            ->whereDate('effective_from', '2026-09-23')->delete();
    }
};
