<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Ai\AiUsage;
use Carbon\CarbonInterface;
use Override;

/**
 * A provider's price for one model from one day on. Prices are micro-dollars
 * per million tokens, so $0.40 per million is 400000.
 *
 * @see database/migrations/2026_09_23_000001_create_ai_model_prices_table.php
 */
class AiModelPrice extends AbstractModel
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'provider', 'model',
        'input_per_million_micros', 'cached_per_million_micros', 'output_per_million_micros',
        'effective_from', 'source_url',
    ];

    /**
     * The price in effect on `$day`: the latest row that had already started.
     *A dated name the provider serves ('gpt-4.1-mini-') is billed at
     * the price of its family ('gpt-4.1-mini') unless it has a row of its own.
     */
    public static function inEffect(string $provider, string $model, CarbonInterface $day): ?self
    {
        foreach (self::namesFor($model) as $name) {
            $price = self::query()
                ->where('provider', $provider)
                ->where('model', $name)
                ->whereDate('effective_from', '<=', $day->toDateString())
                ->orderByDesc('effective_from')
                ->first();

            if ($price !== null) {
                return $price;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public static function namesFor(string $model): array
    {
        $family = (string) preg_replace('/-\d{4}-\d{2}-\d{2}$/', '', $model);

        return array_values(array_unique([$model, $family]));
    }

    /**
     * Micro-dollars, rounded to the nearest one. Cached tokens are part of the
     * prompt and are charged at their own price instead of the input price.
     */
    public function costOf(AiUsage $usage): int
    {
        $cached = max(0, min($usage->cachedTokens, $usage->promptTokens));
        $fresh = max(0, $usage->promptTokens - $cached);

        $perMillion = $fresh * $this->input_per_million_micros
            + $cached * $this->cached_per_million_micros
            + max(0, $usage->completionTokens) * $this->output_per_million_micros;

        return intdiv($perMillion + 500_000, 1_000_000);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'input_per_million_micros' => 'integer',
            'cached_per_million_micros' => 'integer',
            'output_per_million_micros' => 'integer',
            'effective_from' => 'date',
        ];
    }
}
