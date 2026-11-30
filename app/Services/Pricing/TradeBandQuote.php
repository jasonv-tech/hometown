<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Domain\Pricing\Quote;
use App\Domain\Pricing\QuoteStep;
use App\Enums\RateSource;
use Illuminate\Support\Facades\Log;

/**
 * Every trade outside general contractor work: a band around hours times the rate, the rate guarded against a wrong row
 * and the total against a trip shorter than the drive. The reasoning is in docs/internal/audit/PricingEngine.md.
 */
final readonly class TradeBandQuote
{
    public function price(PricedWork $work): ?Quote
    {
        $band = $work->exact ? QuoteLines::BAND : QuoteLines::FALLBACK_BAND;
        $guarded = $this->guardedRate($work);
        $hourly = $guarded ?? $work->hourly;
        $mid = $work->laborHours * $hourly;

        // Nobody starts a truck for free: the minimum is in billable hours at the rate that decided this quote.
        $tripHours = QuoteLines::tripMinimumHours($work->rate);
        $minimum = $tripHours * $hourly > $mid ? $tripHours : null;
        $mid = $minimum !== null ? $tripHours * $hourly : $mid;
        if (QuoteLines::tooLongOnSite($work)) {
            return null;
        }

        // The Quote reports 'band' when the guard moved the rate, and the breakdown says the same thing.
        $source = $guarded !== null ? RateSource::Band->value : $work->rateSource;

        return $work->quote($hourly, $source, $mid * (1 - $band), $mid * (1 + $band), $this->steps($work, $hourly, $source, $minimum), $minimum, $guarded);
    }

    /**
     * The rate the guard puts in place of the one given, or null when it stands: a floor for a rate nobody set (a third
     * of typical for a pro's own), and the absurdity ceiling at three times typical.
     */
    private function guardedRate(PricedWork $work): ?float
    {
        $rate = $work->rate;
        $floor = RateSource::from($work->rateSource)->isOwnRate() ? ($rate->typical_hourly ?? 0.0) / 3 : ($rate->hourly_band_min ?? 0.0);
        $ceiling = max($rate->hourly_band_max ?? 0.0, ($rate->typical_hourly ?? 0.0) * 3);
        if ($ceiling > 0 && $work->hourly > $ceiling) {
            Log::warning('[PricingEngine] rate above the absurdity ceiling, clamped', ['task' => $rate->slug, 'offered' => $work->hourly, 'ceiling' => $ceiling, 'source' => $work->rateSource]);

            return $ceiling;
        }

        return $floor > 0 && $work->hourly < $floor ? $floor : null;
    }

    /**
     * The breakdown line by line, so a customer can follow how the price was reached.
     *
     * @return list<QuoteStep>
     */
    private function steps(PricedWork $work, float $hourly, string $source, ?float $minimum): array
    {
        $steps = $work->byTheHour ? $this->byTheHour($work, $hourly, $source) : $this->measured($work, $hourly, $source);
        if ($minimum !== null) {
            $steps[] = QuoteLines::trip($minimum);
        }

        return $steps;
    }

    /** @return list<QuoteStep> */
    private function byTheHour(PricedWork $work, float $hourly, string $source): array
    {
        $rate = $work->rate;
        $trade = str_replace('_', ' ', $rate->trade);
        $money = number_format($hourly, 2);
        $perHour = ['rate' => [$hourly, 2]];
        $crew = $work->crew > 1 ? ' with a crew of '.$work->crew : '';

        return [
            new QuoteStep(
                $work->crew > 1 ? 'band_scope_by_hour_crew' : 'band_scope_by_hour',
                ['trade' => $rate->trade, 'action' => $rate->action, 'hours' => [$work->elapsed, -1], 'crew' => (string) $work->crew],
                sprintf('Scope: %s (%s). No size given, so it is priced from about %s on site%s and confirmed when the pro sees it', $trade, str_replace('_', ' ', $rate->action), QuoteLines::hoursLabel($work->elapsed), $crew),
            ),
            match ($source) {
                RateSource::Skill->value => new QuoteStep('rate_skill', [...$perHour, 'trade' => $rate->trade], sprintf('Rate: $%s/hr, this pro\'s own rate for %s', $money, $trade)),
                RateSource::Company->value => new QuoteStep('rate_company', $perHour, sprintf('Rate: $%s/hr, this pro\'s shop rate', $money)),
                RateSource::Tenant->value => new QuoteStep('rate_tenant', $perHour, sprintf('Rate: $%s/hr, this business\'s own rate', $money)),
                RateSource::Override->value => new QuoteStep('rate_override', $perHour, sprintf('Rate: $%s/hr, the rate given for this estimate', $money)),
                default => new QuoteStep('rate_going', [...$perHour, 'trade' => $rate->trade], sprintf('Rate: $%s/hr, going rate for %s work', $money, $trade)),
            },
            new QuoteStep('labor_man_hours', ['hours' => [$work->laborHours, 2], ...$perHour, 'total' => [$work->laborHours * $hourly, 2]], sprintf('Labor: %.2f man-hours x $%s = $%s', $work->laborHours, $money, number_format($work->laborHours * $hourly, 2))),
        ];
    }

    /** @return list<QuoteStep> */
    private function measured(PricedWork $work, float $hourly, string $source): array
    {
        $rate = $work->rate;
        $unit = str_replace('_', ' ', $rate->unit);
        $trade = str_replace('_', ' ', $rate->trade);
        $money = number_format($hourly, 2);
        $perHour = ['rate' => [$hourly, 2]];
        $steps = [
            new QuoteStep('band_scope', ['qty' => [$work->quantity, -2], 'unit' => $rate->unit, 'trade' => $rate->trade, 'action' => $rate->action], sprintf('Scope: %s %s of %s (%s)', QuoteLines::number($work->quantity, 2), $unit, $trade, str_replace('_', ' ', $rate->action))),
            // Two decimals, and the minimum named when it decided the answer: the customer may check the sum.
            QuoteLines::hours($rate, $work->quantity, $unit, $work->laborHours),
            $this->rateLine($work, $hourly, $source),
            new QuoteStep('band_labor', ['hours' => [$work->laborHours, 2], ...$perHour, 'total' => [$work->laborHours * $hourly, 2]], sprintf('Labor: %.2f h x $%s = $%s', $work->laborHours, $money, number_format($work->laborHours * $hourly, 2))),
        ];
        if ($work->crew > 1) {
            $steps[] = new QuoteStep('band_crew', ['crew' => (string) $work->crew, 'hours' => [$work->laborHours, 1], 'elapsed' => [$work->elapsed, 1]], sprintf('Crew of %d: same %.1f man-hours and the same cost, finished in about %.1f hours on site', $work->crew, $work->laborHours, $work->elapsed));
        }

        return $steps;
    }

    private function rateLine(PricedWork $work, float $hourly, string $source): QuoteStep
    {
        $rate = $work->rate;
        $trade = str_replace('_', ' ', $rate->trade);
        $money = number_format($hourly, 2);
        $perHour = ['rate' => [$hourly, 2]];
        $cap = $rate->hourly_band_max ?? 0.0;

        return match ($source) {
            RateSource::Skill->value => new QuoteStep('band_rate_skill', [...$perHour, 'trade' => $rate->trade], sprintf('Rate: $%s/hr — this pro\'s own rate for %s', $money, $trade)),
            RateSource::Company->value => new QuoteStep('band_rate_company', $perHour, sprintf('Rate: $%s/hr — this pro\'s shop rate', $money)),
            RateSource::Tenant->value => new QuoteStep('rate_tenant', $perHour, sprintf('Rate: $%s/hr, this business\'s own rate', $money)),
            RateSource::Override->value => new QuoteStep('rate_override', $perHour, sprintf('Rate: $%s/hr, the rate given for this estimate', $money)),
            RateSource::Band->value => $hourly >= ($cap !== 0.0 ? $cap : PHP_FLOAT_MAX)
                ? new QuoteStep('band_rate_capped', [...$perHour, 'trade' => $rate->trade], sprintf('Rate: $%s/hr — capped at the top of what %s work goes for', $money, $trade))
                : new QuoteStep('band_rate_floor', [...$perHour, 'trade' => $rate->trade], sprintf('Rate: $%s/hr — raised to the floor for %s work', $money, $trade)),
            default => new QuoteStep('band_rate_going', [...$perHour, 'trade' => $rate->trade], sprintf('Rate: $%s/hr — going rate for %s work, no rate on file', $money, $trade)),
        };
    }
}
