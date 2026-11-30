<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Support\EmailDate;
use App\Support\Timezone;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;

/** Where a job stands against the clock, in the business day: earlier today, coming up, past due, to close, and the scopes that list them. */
trait ReadsItsDay
{
    /**
     * Booked for earlier today, its hour gone, and nobody has marked it on the
     * way, started or done: not "next", and not to close until the day ends.
     */
    public function isEarlierToday(): bool
    {
        return in_array($this->status, self::BOOKED, true)
            && $this->scheduled_at !== null
            && $this->scheduled_at->lt(now())
            && $this->scheduled_at->gte($this->startOfBusinessDay());
    }

    /**
     * The same rule as the pastDue scope, for one row: a job from earlier today is still
     * today's. The customer's rule, and the one that stops "on the way" after the day.
     */
    public function isPastDue(): bool
    {
        return in_array($this->status, self::CONFIRMED, true)
            && $this->scheduled_at !== null
            && $this->scheduled_at->lt($this->startOfBusinessDay());
    }

    /**
     * Booked and still to come for the pro, or not given a day yet: not to close.
     * Not the ahead scope, which also counts jobs under way.
     */
    public function isComingUp(): bool
    {
        return in_array($this->status, self::BOOKED, true)
            && ! $this->isToClose()
            && ($this->scheduled_at === null || $this->scheduled_at->gte($this->startOfBusinessDay()));
    }

    /** The same rule as the toClose scope, for one row. */
    public function isToClose(): bool
    {
        return in_array($this->status, self::CONFIRMED, true)
            && $this->scheduled_at !== null
            && $this->scheduled_at->lt(now());
    }

    /**
     * Booked for a later day where the jobs happen: nobody is on the way to it or
     * working on it yet, and saying so texts the customer at once, even at night.
     */
    public function isForALaterDay(): bool
    {
        return $this->scheduled_at !== null && $this->scheduled_at->gte($this->startOfBusinessDay()->addDay());
    }

    /**
     * Not on the job's day: a later one, or one that passed with the job still booked.
     * On the way, arrived and started wait for the day (on the way and started text the
     * customer at once), and a day that passed is closed as done or as a visit that didn't happen.
     */
    public function isOffItsDay(): bool
    {
        return $this->isForALaterDay() || $this->isPastDue();
    }

    /** Why the job cannot be on the way now, for whoever tried: "This job is on Fri,. …". */
    public function offItsDayNote(): string
    {
        return $this->isPastDue()
            ? 'This job was on '.EmailDate::day($this->scheduled_at).'. Mark it done, or say it didn’t happen.'
            : 'This job is on '.EmailDate::day($this->scheduled_at).'. It can be marked on the way or started that day.';
    }

    /**
     * Still to happen or under way. One left "scheduled" on a day that has passed is not;
     * a request still waiting for the pro to give it a time is.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function ahead(Builder $query): void
    {
        $query->where(fn (\Illuminate\Contracts\Database\Query\Builder $q): \Illuminate\Contracts\Database\Query\Builder => $q->whereIn('status', self::UNDER_WAY)
            ->orWhere(fn (\Illuminate\Contracts\Database\Query\Builder $q): Builder|\Illuminate\Database\Query\Builder => $q->whereIn('status', self::BOOKED)->where('scheduled_at', '>=', $this->startOfBusinessDay()))
            ->orWhere(fn (\Illuminate\Contracts\Database\Query\Builder $q): Builder|\Illuminate\Database\Query\Builder => $q->where('status', 'pending')->whereNull('scheduled_at')));
    }

    /**
     * By the time, and a request with no time yet after the ones that have one.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function soonestFirst(Builder $query): void
    {
        $query->orderByRaw('CASE WHEN scheduled_at IS NULL THEN 1 ELSE 0 END')->oldest('scheduled_at');
    }

    /**
     * Today's jobs where they happen, however they stand: done, under way, to close
     * or still to come; not the ones called off. The calendar's "Today", the daily
     * brief's "Jobs today", End of day and the panel count the day this way.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function onToday(Builder $query): void
    {
        $day = now(Timezone::BUSINESS);

        $query->whereNotIn('status', ['cancelled', 'declined'])->scheduledWithin($day->copy()->startOfDay(), $day->copy()->endOfDay());
    }

    /**
     * On today's schedule where the jobs happen, and not closed yet: still to come, under way, or to close from earlier
     * today. The home's greeting and Homie's summary count this; a job at 11:00 still open at 2 PM is on today's
     * schedule, not off it.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function scheduledToday(Builder $query): void
    {
        $day = now(Timezone::BUSINESS);

        $query->whereIn('status', [...self::BOOKED, ...self::UNDER_WAY])->scheduledWithin($day->copy()->startOfDay(), $day->copy()->endOfDay());
    }

    /**
     * Set between two moments, given in any zone.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function scheduledWithin(Builder $query, CarbonInterface $from, CarbonInterface $to): void
    {
        $zone = Config::string('app.timezone');
        $query->whereBetween('scheduled_at', [$from->copy()->setTimezone($zone), $to->copy()->setTimezone($zone)]);
    }

    /**
     * Left "scheduled" on a day that has passed: the pro never closed it.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function pastDue(Builder $query): void
    {
        $query->whereIn('status', self::CONFIRMED)->where('scheduled_at', '<', $this->startOfBusinessDay());
    }

    /**
     * For whoever does the work, the pro and the team, a confirmed job is to close once its hour has passed: "To close"
     * lists it with "It's done" and "It didn't happen", and it is not ahead any more. More in
     * docs/internal/audit/ReadsItsDay.md.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function toClose(Builder $query): void
    {
        $query->whereIn('status', self::CONFIRMED)->where('scheduled_at', '<', now());
    }

    /**
     * From the start of today, where the jobs happen: with toClose, today's jobs still to close.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function fromToday(Builder $query): void
    {
        $query->where('scheduled_at', '>=', $this->startOfBusinessDay());
    }

    /**
     * Jobs to close in the order to take them: today's first, which the pro can still reach or move, then the oldest.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function todaysFirst(Builder $query): void
    {
        $query->orderByRaw('CASE WHEN scheduled_at >= ? THEN 0 ELSE 1 END', [$this->startOfBusinessDay()])->oldest('scheduled_at');
    }

    /**
     * Still to come for the pro and the team: under way, confirmed for an hour not yet here, or a request for today
     * nobody has confirmed. A confirmed job whose hour has passed is to close instead (toClose).
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function stillToCome(Builder $query): void
    {
        $query->where(fn (\Illuminate\Contracts\Database\Query\Builder $q): \Illuminate\Contracts\Database\Query\Builder => $q->whereIn('status', self::UNDER_WAY)
            ->orWhere(fn (\Illuminate\Contracts\Database\Query\Builder $q): Builder|\Illuminate\Database\Query\Builder => $q->whereIn('status', self::CONFIRMED)->where('scheduled_at', '>=', now()))
            ->orWhere(fn (\Illuminate\Contracts\Database\Query\Builder $q): Builder|\Illuminate\Database\Query\Builder => $q->where('status', 'pending')->where('scheduled_at', '>=', $this->startOfBusinessDay())));
    }

    /** Midnight where the jobs happen, in the zone the times are stored in. */
    private function startOfBusinessDay(): Carbon
    {
        return today()->setTimezone(Config::string('app.timezone'));
    }
}
