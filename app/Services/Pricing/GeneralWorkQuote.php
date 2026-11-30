<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Domain\Pricing\Quote;
use App\Domain\Pricing\QuoteStep;
use App\Enums\RateSource;
use App\Support\Typed;

/**
 * General contractor work as the owner prices it: $75-$100 an hour for the lead and $30 for each extra person, times the
 * hours on site. A pro with their own rate keeps it. The reasoning is in docs/internal/audit/PricingEngine.md.
 */
final readonly class GeneralWorkQuote
{
    public function price(PricedWork $work): ?Quote
    {
        [$low, $high, $lead, $source] = $this->band($work);
        $helperRate = Typed::float(data_get(config('pricing.engine.labor'), 'helper_hourly', 30));
        $helpers = max(0, $work->crew - 1);
        $crewLow = $low + $helperRate * $helpers;
        $crewHigh = $high + $helperRate * $helpers;
        if (QuoteLines::tooLongOnSite($work)) {
            return null;
        }

        $tripHours = QuoteLines::tripMinimumHours($work->rate);
        $minimum = $tripHours > 0 && $work->elapsed < $tripHours ? $tripHours : null;
        $billed = $minimum ?? $work->elapsed;

        // Per man-hour, so impliedHourly() stays true to the price: a helper costs less than the lead.
        $perManHour = $work->laborHours > 0
            ? round(((($crewLow + $crewHigh) / 2) * $work->elapsed) / $work->laborHours, 2)
            : round(($low + $high) / 2, 2);

        return $work->quote($perManHour, $source, $billed * $crewLow, $billed * $crewHigh, $this->steps($work, $billed, [$low, $high, $lead], $helperRate, $source, $minimum), $minimum);
    }

    /**
     * The lead's hourly range and whose rate it is: the owner's range, or the pro's own rate around itself, kept under $100
     * unless they set more, and clamped only at the absurdity line.
     *
     * @return array{float, float, float, string} low, high, the lead's rate and its source
     */
    private function band(PricedWork $work): array
    {
        $labor = config('pricing.engine.labor');
        $cap = Typed::float(data_get($labor, 'hourly_max', 100));
        if (! RateSource::from($work->rateSource)->isOwnRate()) {
            return [Typed::float(data_get($labor, 'hourly_min', 75)), $cap, $work->hourly, RateSource::General->value];
        }

        // A rate under a third of typical is a missing digit, not a price anyone meant.
        $lead = max($work->hourly, ($work->rate->typical_hourly ?? 0.0) / 3);
        if ($lead <= $cap) {
            return [$lead * (1 - QuoteLines::BAND), min($lead * (1 + QuoteLines::BAND), $cap), $lead, $work->rateSource];
        }

        $absurd = max($work->rate->hourly_band_max ?? 0.0, ($work->rate->typical_hourly ?? 0.0) * 3);
        $clamped = $absurd > 0 && $lead > $absurd;
        $lead = $clamped ? $absurd : $lead;

        return [$lead * (1 - QuoteLines::BAND), $lead * (1 + QuoteLines::BAND), $lead, $clamped ? RateSource::Band->value : $work->rateSource];
    }

    /**
     * The breakdown for general work, in the same plain terms as the price.
     *
     * @param  array{float, float, float}  $band  low, high and the lead's rate
     * @return list<QuoteStep>
     */
    private function steps(PricedWork $work, float $billed, array $band, float $helperRate, string $source, ?float $minimum): array
    {
        [$low, $high] = $band;
        $steps = $this->scope($work);
        if ($work->crew > 1) {
            $steps[] = new QuoteStep('crew_on_site', ['crew' => (string) $work->crew, 'hours' => [$work->elapsed, 1]], sprintf('Crew of %d: about %.1f hours on site', $work->crew, $work->elapsed));
        }

        $steps[] = $this->rateLine($work, $band, $source);
        if ($work->crew > 1) {
            $steps[] = new QuoteStep('extra_person', ['rate' => (string) (int) round($helperRate), 'extra' => (string) ($work->crew - 1)], sprintf('Each extra person: + $%d/hr (%d extra)', (int) round($helperRate), $work->crew - 1));
        }

        $helpers = max(0, $work->crew - 1);
        $rateLow = (int) round($low + $helperRate * $helpers);
        $rateHigh = (int) round($high + $helperRate * $helpers);
        $min = $billed * ($low + $helperRate * $helpers);
        $max = $billed * ($high + $helperRate * $helpers);
        $steps[] = new QuoteStep(
            'general_labor',
            ['hours' => [$billed, 2], 'low' => (string) $rateLow, 'high' => (string) $rateHigh, 'min' => [$min, 2], 'max' => [$max, 2]],
            sprintf('Labor: %.2f h on site x $%d-$%d/hr = $%s-$%s', $billed, $rateLow, $rateHigh, number_format($min, 2), number_format($max, 2)),
        );

        if ($minimum !== null) {
            $steps[] = QuoteLines::trip($minimum);
        }

        return $steps;
    }

    /** @return list<QuoteStep> */
    private function scope(PricedWork $work): array
    {
        $rate = $work->rate;
        $what = str_replace('_', ' ', $rate->trade).' ('.str_replace('_', ' ', $rate->action).')';
        $names = ['trade' => $rate->trade, 'action' => $rate->action];
        if ($work->byTheHour) {
            return [new QuoteStep('general_scope_by_hour', [...$names, 'hours' => [$work->elapsed, -1]], sprintf('Scope: %s. No size given, so it is priced from about %s on site and confirmed when the pro sees it', $what, QuoteLines::hoursLabel($work->elapsed)))];
        }

        $unit = str_replace('_', ' ', $rate->unit);

        return [
            new QuoteStep('general_scope', [...$names, 'qty' => [$work->quantity, -3], 'unit' => $rate->unit], sprintf('Scope: %s %s of %s', QuoteLines::number($work->quantity, 3), $unit, $what)),
            QuoteLines::hours($rate, $work->quantity, $unit, $work->laborHours),
        ];
    }

    /** @param  array{float, float, float}  $band  low, high and the lead's rate */
    private function rateLine(PricedWork $work, array $band, string $source): QuoteStep
    {
        [$low, $high, $lead] = $band;
        $range = ['low' => (string) (int) round($low), 'high' => (string) (int) round($high)];

        return match ($source) {
            RateSource::Skill->value, RateSource::Company->value => new QuoteStep('general_rate_own', [...$range, 'lead' => [$lead, 2]], sprintf('Rate: $%d-$%d/hr, around this pro\'s own rate of $%s/hr', (int) round($low), (int) round($high), number_format($lead, 2))),
            RateSource::Tenant->value, RateSource::Override->value => new QuoteStep('general_rate_business', [...$range, 'lead' => [$lead, 2]], sprintf('Rate: $%d-$%d/hr, around this business\'s own rate of $%s/hr', (int) round($low), (int) round($high), number_format($lead, 2))),
            RateSource::Band->value => new QuoteStep('general_rate_band', [...$range, 'trade' => $work->rate->trade], sprintf('Rate: $%d-$%d/hr, capped at what %s work can bill', (int) round($low), (int) round($high), str_replace('_', ' ', $work->rate->trade))),
            default => new QuoteStep('general_rate', $range, sprintf('Rate: $%d-$%d/hr for general contractor work', (int) round($low), (int) round($high))),
        };
    }
}
