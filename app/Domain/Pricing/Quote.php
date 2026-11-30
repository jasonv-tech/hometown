<?php

declare(strict_types=1);

namespace App\Domain\Pricing;

/**
 * A price with its reasoning attached. Every number here can be traced back: hours came from a row, the rate came from
 * a contractor's own setting, the total is one multiplication. That is the whole point, the old quote was a sentence
 * the model wrote, and nobody could say where it came from or check it afterwards.
 */
final readonly class Quote
{
    /**
     * @param  list<string>  $steps
     * @param  list<array{key: string, params: array<string, string|array{0: float, 1: int}>}>  $stepKeys
     */
    public function __construct(
        public string $taskSlug,
        public string $unit,
        public float $quantity,
        public float $laborHours,
        public float $elapsedHours,
        public int $crewSize,
        public float $hourlyRate,
        // an App\Enums\RateSource value: skill | company | typical | band | general
        public string $rateSource,
        public float $priceMin,
        public float $priceMax,
        public bool $isExactMatch,
        public ?float $bandFloorApplied = null,
        // the breakdown the owner asked for
        public array $steps = [],
        // Priced from the hours on site because nobody could give the size.
        public bool $byTheHour = false,
        // The visit minimum it is charged as, when the work takes less: the
        // trip out costs the same either way. Null when the hours decide.
        public ?float $minimumHours = null,
        // The same breakdown as keys and parameters, for a locale other than English.
        public array $stepKeys = [],
    ) {}

    /** No thousands separator, deliberately. More in docs/internal/audit/Quote.md. */
    public function priceRange(): string
    {
        $min = (int) round($this->priceMin);
        $max = (int) round($this->priceMax);

        return $min === $max ? '$'.$min : '$'.$min.'-$'.$max;
    }

    /**
     * The rate this quote implies, taken from the middle of the band. Measured off priceMin it was always the rate
     * minus the band width, so a quote just raised TO the $45 floor reported $36, under its own floor. Any check
     * comparing this against the band would have flagged the corrected quotes and passed the broken ones.
     */
    public function impliedHourly(): float
    {
        if ($this->laborHours <= 0) {
            return 0.0;
        }

        return round((($this->priceMin + $this->priceMax) / 2) / $this->laborHours, 2);
    }

    /**
     * How the calendar should be blocked: how many days, and how long each. Deliberately not a single minute count. A
     * 25-day deck flattened to "480 minutes" is not a conservative estimate, it is a 24x lie in the direction that
     * causes double bookings, the other 24 days stay bookable. More in docs/internal/audit/Quote.md.
     *
     * @return array{days:int, minutes_per_day:int, total_minutes:int}
     */
    public function calendarBlocks(int $minutesPerDay = 480): array
    {
        $minutesPerDay = max(60, $minutesPerDay);
        $total = max(30, (int) round($this->elapsedHours * 60));

        return [
            'days' => (int) max(1, ceil($total / $minutesPerDay)),
            'minutes_per_day' => min($minutesPerDay, $total),
            'total_minutes' => $total,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    /** How long the first visit holds on the calendar: the whole job when it fits a day, a full day otherwise. */
    public function firstVisitMinutes(int $minutesPerDay = 480): int
    {
        return $this->calendarBlocks($minutesPerDay)['minutes_per_day'];
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'task_slug' => $this->taskSlug,
            'labor_hours' => $this->laborHours,
            'elapsed_hours' => $this->elapsedHours,
            'crew_size' => $this->crewSize,
            'hourly_rate' => $this->hourlyRate,
            'rate_source' => $this->rateSource,
            'price_min' => round($this->priceMin, 2),
            'price_max' => round($this->priceMax, 2),
            'price_range' => $this->priceRange(),
            'implied_hourly' => $this->impliedHourly(),
            'exact_match' => $this->isExactMatch,
            'band_floor_applied' => $this->bandFloorApplied,
            'by_the_hour' => $this->byTheHour,
            'calendar' => $this->calendarBlocks(),
            'steps' => $this->steps,
            'step_keys' => $this->stepKeys,
        ];
    }
}
