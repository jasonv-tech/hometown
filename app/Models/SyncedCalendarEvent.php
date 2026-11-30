<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Override;

class SyncedCalendarEvent extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'user_id',
        'google_event_id',
        'title',
        'description',
        'start_at',
        'end_at',
        'status',
        'is_all_day',
        'metadata',
    ];

    /**
     * Check if this event conflicts with a given time range.
     */
    public function conflictsWith(Carbon $start, Carbon $end): bool
    {
        return $this->start_at < $end && $this->end_at > $start;
    }

    /**
     * Scope to get upcoming events.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function upcoming(Builder $query): void
    {
        $query->where('start_at', '>=', now())
            ->where('status', '!=', 'cancelled')
            ->oldest('start_at');
    }

    /**
     * Scope to get events within a date range.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function inRange(Builder $query, Carbon $from, Carbon $to): void
    {
        $query->where('start_at', '<', $to)
            ->where('end_at', '>', $from)
            ->where('status', '!=', 'cancelled');
    }

    /**
     * Events not cancelled.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('status', '!=', 'cancelled');
    }

    /** @return Attribute<int, never> */
    protected function durationMinutes(): Attribute
    {
        return Attribute::make(get: function (): int {
            if ($this->start_at === null || $this->end_at === null) {
                return 0;
            }

            return (int) $this->start_at->diffInMinutes($this->end_at);
        });
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'is_all_day' => 'boolean',
            'metadata' => 'array',
        ];
    }
}
