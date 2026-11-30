<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * How long a piece of work takes. Never how much it costs.
 *
 * @see database/migrations/2026_08_27_000001_create_task_rates_table.php
 */
class TaskRate extends Model
{
    protected $fillable = [
        'slug', 'trade', 'action', 'specialty_slug', 'unit',
        'setup_hours', 'hours_per_unit', 'min_hours', 'crew_size',
        'hourly_band_min', 'hourly_band_max', 'typical_hourly',
        'status', 'source_url', 'confidence', 'researched_at', 'notes', 'research_query',
    ];

    public static function normaliseKey(string $value): string
    {
        $value = strtolower(str_replace([' ', '-'], '_', trim($value)));

        return trim((string) preg_replace('/_+/', '_', $value), '_');
    }

    /**
     * Man-hours for a quantity of this work. Setup is charged once, the drive out, unloading, laying out the run, and
     * the rest scales with the job. That is what makes 100ft of fence cost fewer hours per foot than 40ft, which is
     * what the real numbers show. More in docs/internal/audit/TaskRate.md.
     *
     * @param  int|null  $crew  how many people, when the caller knows better than the row. Only meaningful for hourly work.
     */
    public function laborHours(float $quantity, ?int $crew = null): float
    {
        $perUnit = (float) $this->hours_per_unit;

        if ($this->unit === 'hour' && $crew !== null && $crew !== (int) $this->crew_size) {
            // The row's hours-per-hour IS its crew. Re-scale to the crew the
            // customer actually asked for.
            $perUnit *= $crew / max(1, (int) $this->crew_size);
        }

        $hours = $this->setup_hours + ($quantity * $perUnit);

        return round(max($hours, $this->min_hours), 2);
    }

    /** What the trade normally charges an hour, then the floor of its band, then $75. */
    public function usualHourly(): float
    {
        foreach ([$this->typical_hourly, $this->hourly_band_min] as $figure) {
            if ($figure !== null && (float) $figure > 0) {
                return (float) $figure;
            }
        }

        return 75.0;
    }

    /**
     * The resolver normalises what it looks *up*; nothing normalised what got written. A row saved as 'Fence'/'Install'
     * silently stopped matching in SQLite and stopped counting as an exact match in MySQL, the same data behaving
     * differently per database. Normalise on the way in, once.
     */
    /** @return Attribute<string, string|null> */
    protected function trade(): Attribute
    {
        return Attribute::make(set: fn (?string $value): array => ['trade' => $value === null ? null : self::normaliseKey($value)]);
    }

    /** @return Attribute<string, string|null> */
    protected function action(): Attribute
    {
        return Attribute::make(set: fn (?string $value): array => ['action' => $value === null ? null : self::normaliseKey($value)]);
    }

    /**
     * Rows a quote is allowed to use. Research writes rows as 'candidate' and they stay out of every quote until a
     * human who knows the trade approves them. That is the whole safety story for the research layer: a bad number
     * found on the web cannot reach a customer on its own.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function quotable(Builder $query): void
    {
        $query->whereIn('status', ['seed', 'approved']);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'setup_hours' => 'float',
            'hours_per_unit' => 'float',
            'min_hours' => 'float',
            'crew_size' => 'integer',
            'hourly_band_min' => 'float',
            'hourly_band_max' => 'float',
            'typical_hourly' => 'float',
            'confidence' => 'float',
            'researched_at' => 'datetime',
        ];
    }
}
