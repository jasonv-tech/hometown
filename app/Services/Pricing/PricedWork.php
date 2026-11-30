<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Domain\Pricing\Quote;
use App\Domain\Pricing\QuoteStep;
use App\Models\TaskRate;

/** The job as the engine reads it before pricing: the row, how much, how long, by whom and at whose rate. */
final readonly class PricedWork
{
    public function __construct(
        public TaskRate $rate,
        public float $quantity,
        public float $laborHours,
        public float $elapsed,
        public int $crew,
        public float $hourly,
        public string $rateSource,
        public bool $exact,
        public bool $byTheHour = false,
    ) {}

    /** The same work at the rate that prices it and whose rate that is. */
    public function withRate(float $hourly, string $rateSource): self
    {
        return new self($this->rate, $this->quantity, $this->laborHours, $this->elapsed, $this->crew, $hourly, $rateSource, $this->exact, $this->byTheHour);
    }

    /** @param  list<QuoteStep>  $breakdown */
    public function quote(float $hourlyRate, string $source, float $min, float $max, array $breakdown, ?float $minimumHours, ?float $bandFloorApplied = null): Quote
    {
        return new Quote(
            taskSlug: $this->rate->slug,
            unit: $this->byTheHour ? 'hour' : $this->rate->unit,
            quantity: $this->quantity,
            laborHours: $this->laborHours,
            elapsedHours: $this->elapsed,
            crewSize: $this->crew,
            hourlyRate: $hourlyRate,
            rateSource: $source,
            priceMin: round($min, 2),
            priceMax: round($max, 2),
            isExactMatch: $this->exact,
            bandFloorApplied: $bandFloorApplied,
            steps: array_map(static fn (QuoteStep $step): string => $step->text, $breakdown),
            byTheHour: $this->byTheHour,
            minimumHours: $minimumHours,
            stepKeys: array_map(static fn (QuoteStep $step): array => $step->toArray(), $breakdown),
        );
    }
}
