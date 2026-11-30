<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Domain\Pricing\QuoteStep;
use App\Models\TaskRate;
use App\Support\Typed;
use Illuminate\Support\Facades\Log;

/** What both ways of pricing share: the band's width, the trip minimum, the hours line and the length on site. */
final class QuoteLines
{
    /** Plus or minus a fifth around the midpoint, as the prompts promise the customer. */
    public const float BAND = 0.20;

    /** A fallback row is a guess about which trade this even is: widen it. */
    public const float FALLBACK_BAND = 0.35;

    /** The hours a visit is charged at least, or 0 when the work is routed and has no trip of its own. */
    public static function tripMinimumHours(TaskRate $rate): float
    {
        $exempt = (array) config('pricing.engine.trip_minimum_exempt', []);
        $routed = in_array((string) $rate->specialty_slug, $exempt, true) || in_array($rate->slug, $exempt, true);

        return $routed ? 0.0 : Typed::float(config('pricing.engine.trip_minimum_hours', 1.5));
    }

    /** Nothing residential runs a month on site: a figure like that was fed the wrong unit, and no quote beats it. */
    public static function tooLongOnSite(PricedWork $work): bool
    {
        $maxElapsed = Typed::float(config('pricing.engine.max_elapsed_hours', 0));
        if ($maxElapsed <= 0 || $work->elapsed <= $maxElapsed) {
            return false;
        }

        Log::info('[PricingEngine] that is not a job, that is a year', ['task' => $work->rate->slug, 'quantity' => $work->quantity, 'elapsed_hours' => $work->elapsed]);

        return true;
    }

    /** The hours line: setup plus the per-unit hours, and the minimum when it decided the answer. */
    public static function hours(TaskRate $rate, float $quantity, string $unit, float $laborHours): QuoteStep
    {
        $qty = self::number($quantity, 3);
        $raw = $rate->setup_hours + ($quantity * $rate->hours_per_unit);
        $params = ['qty' => [$quantity, -3], 'per' => [(float) $rate->hours_per_unit, 4], 'unit' => $rate->unit, 'total' => [$raw, 2]];
        $key = 'hours';
        $text = sprintf('Hours: %s x %.4f per %s = %.2f man-hours', $qty, $rate->hours_per_unit, $unit, $raw);
        if ($rate->setup_hours > 0) {
            $key = 'hours_setup';
            $params['setup'] = [(float) $rate->setup_hours, 2];
            $text = sprintf('Hours: %.2f setup + (%s x %.4f per %s) = %.2f man-hours', $rate->setup_hours, $qty, $rate->hours_per_unit, $unit, $raw);
        }

        if (round($raw, 2) < round($laborHours, 2)) {
            $key .= '_raised';
            $params['minimum'] = [(float) $rate->min_hours, 2];
            $text .= sprintf(", raised to this work's %.2f h minimum", $rate->min_hours);
        }

        return new QuoteStep($key, $params, $text);
    }

    public static function trip(float $tripHours): QuoteStep
    {
        return new QuoteStep('trip_minimum', ['hours' => [$tripHours, 1]], sprintf('Charged as a %.1f-hour minimum: the job is shorter than that, and the trip out is the same either way', $tripHours));
    }

    public static function hoursLabel(float $hours): string
    {
        $h = self::number($hours, 1);

        return $h === '1' ? '1 hour' : $h.' hours';
    }

    /** "2.5", "100", never "2.500" or "100.0". */
    public static function number(float $value, int $decimals): string
    {
        return rtrim(rtrim(number_format($value, $decimals, '.', ''), '0'), '.');
    }
}
