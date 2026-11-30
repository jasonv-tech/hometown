<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\ProviderAvailability;
use App\Models\User;
use App\Support\Timezone;
use App\Support\Typed;
use App\Support\WorkingDay;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Date;

/** When a pro can take a job: their hours, the jobs and holds on their calendar, and their Google calendar. See docs/internal/audit/AvailabilityService.md. */
class AvailabilityService
{
    /** The shortest the overlap scan ever reaches back; the real reach is past the company's longest job. */
    private const int MINIMUM_LOOKBACK_HOURS = 48;

    /** @var array<int, array{0: ?Company, 1: ?ProviderAvailability}> */
    private array $scheduleCache = [];

    /** @var array<int|string, int> */
    private array $lookbackCache = [];

    public function __construct(protected GoogleCalendarService $calendarService) {}

    /**
     * The day's start times, on the hour or the half hour, each lasting until the job is done.
     *
     * @return list<array{start: string, end: string, time_label: string}>
     */
    public function dailySlots(?int $companyId, Carbon $day, int $durationM = 60): array
    {
        $windows = $this->windowsFor($companyId, $day);
        $step = max(30, (int) (ceil($durationM / 30) * 30));
        $slots = [];
        foreach ($windows as [$opens, $closes]) {
            for ($cursor = $opens->copy(); $cursor->lt($closes); $cursor->addMinutes($step)) {
                $ends = WorkingDay::jobEnds($windows, $cursor, $durationM);
                if ($ends instanceof Carbon) {
                    $slots[] = ['start' => $cursor->toIso8601String(), 'end' => $ends->toIso8601String(), 'time_label' => $cursor->format('D M j, g:i A')];
                }
            }
        }

        return $slots;
    }

    /**
     * The day's working hours, earliest first and never overlapping: the company's own, or 8 AM to 6 PM on weekdays for
     * an admin company or a contractor who has not set any.
     *
     * @return list<array{0: Carbon, 1: Carbon}>
     */
    public function windowsFor(?int $companyId, Carbon $day): array
    {
        if ($companyId === null || $companyId === 0) {
            return [];
        }

        [$company, $availability] = $this->scheduleFor($companyId);
        $own = $company?->is_admin === true || $availability?->is_active !== true ? null : $availability;
        $hours = $own?->hoursOn($day) ?? (in_array($day->dayOfWeekIso, [6, 7], true) ? [] : WorkingDay::DEFAULT_HOURS);

        return WorkingDay::windows($hours, $day, $company?->tz() ?? Timezone::BUSINESS);
    }

    /**
     * When a job started at $start is done on the given windows, or null when it cannot start then.
     *
     * @param  list<array{0: Carbon, 1: Carbon}>  $windows
     */
    public function jobEnds(array $windows, Carbon $start, int $durationM): ?Carbon
    {
        return WorkingDay::jobEnds($windows, $start, $durationM);
    }

    /** When a job that starts at $start is done on its day's hours, or $minutes later when it is outside them. */
    public function workEnd(?int $companyId, Carbon $start, int $minutes): Carbon
    {
        $local = $start->copy()->setTimezone(Company::tzOf($companyId));

        return WorkingDay::jobEnds($this->windowsFor($companyId, $local->copy()->startOfDay()), $local, $minutes)
            ?? $start->copy()->addMinutes($minutes);
    }

    /**
     * The next free start times: an admin company offers the next 7 business days, any other the next 30 days. A $from
     * from the caller already carries the lead time.
     *
     * @return list<array{start: string, end: string, time_label: string}>
     */
    public function nextAvailableSlots(?int $companyId, int $durationM = 60, int $count = 3, ?Carbon $from = null): array
    {
        if ($companyId === null || $companyId === 0) {
            return [];
        }

        $company = Company::query()->find($companyId);
        $base = $from?->copy() ?? Date::now();
        $day = $from instanceof Carbon ? $base->copy()->startOfDay() : $base->copy()->addDay()->startOfDay();
        $lastDay = $company?->is_admin === true ? $this->addBusinessDays($base, 7) : $base->copy()->addDays(30);
        $tz = $company?->tz() ?? Timezone::BUSINESS;

        $found = [];
        for (; count($found) < $count && $day->lte($lastDay); $day->addDay()->startOfDay()) {
            array_push($found, ...$this->freeSlotsOn($companyId, $day, $durationM, $tz, $count - count($found)));
        }

        return $found;
    }

    /** True when the job starts inside a window this company works; a company with no hours on file works weekdays. */
    public function isWithinWorkingHours(?int $companyId, Carbon $start): bool
    {
        if ($companyId === null || $companyId === 0) {
            return true;
        }

        $local = $start->copy()->setTimezone(Company::tzOf($companyId));

        return WorkingDay::startsInside($this->windowsFor($companyId, $local->copy()->startOfDay()), $local);
    }

    /**
     * The availability row that governs a moment for a company: the dated row for the contractor's day, else the weekly
     * one. With $lock every calendar write for the company serialises behind it.
     */
    public function availabilityRowFor(?int $companyId, Carbon $at, bool $lock = false): ?ProviderAvailability
    {
        if ($companyId === null || $companyId === 0) {
            return null;
        }

        $day = $at->copy()->setTimezone(Company::tzOf($companyId))->toDateString();
        $query = ProviderAvailability::query()
            ->where('company_id', $companyId)
            ->where(static fn (Builder $row): Builder => $row->whereNull('date')->orWhereDate('date', $day))
            ->orderByRaw('CASE WHEN date IS NULL THEN 1 ELSE 0 END');

        return ($lock ? $query->lockForUpdate() : $query)->first();
    }

    /** Brings the pro's Google calendar up to date, for a caller about to check the hour under a lock. */
    public function refreshExternalCalendars(int $companyId): void
    {
        $owner = Company::query()->with('owner.googleCalendarToken')->find($companyId)?->owner;
        if ($owner instanceof User && $owner->hasGoogleCalendarConnected()) {
            $this->calendarService->syncIfStale($owner);
        }
    }

    /**
     * @param  bool  $respectWorkingHours  false only for a contractor booking their own job: their evening or Saturday is their business
     * @param  int|null  $excludeAppointmentId  the appointment being moved, which must not conflict with itself
     * @param  bool  $includeExternalCalendars  false to answer from this database alone, as under a lock
     */
    public function hasConflict(
        ?int $companyId,
        Carbon $start,
        Carbon $end,
        bool $respectWorkingHours = true,
        ?int $excludeAppointmentId = null,
        bool $includeExternalCalendars = true,
    ): bool {
        if ($respectWorkingHours && ! $this->isWithinWorkingHours($companyId, $start)) {
            return true;
        }

        if ($this->overlapsABooking($companyId, $start, $end, $excludeAppointmentId)) {
            return true;
        }

        $row = $this->availabilityRowFor($companyId, $start);
        if ($row instanceof ProviderAvailability && $row->is_active === true && $row->holdsAnHourIn($start, $end, $excludeAppointmentId)) {
            return true;
        }

        return $includeExternalCalendars && $companyId !== null && $companyId !== 0
            && $this->busyOnGoogle(Company::query()->with('owner.googleCalendarToken')->find($companyId)?->owner, $start, $end);
    }

    /** The client has something in their Google calendar at that time. */
    public function clientHasConflict(User $client, Carbon $start, Carbon $end): bool
    {
        return $this->busyOnGoogle($client, $start, $end);
    }

    public function addBusinessDays(Carbon $date, int $days): Carbon
    {
        $result = $date->copy();
        while ($days > 0) {
            $result->addDay();
            if (! in_array($result->dayOfWeekIso, [6, 7], true)) {
                $days--;
            }
        }

        return $result;
    }

    /** @return list<array{start: string, end: string, time_label: string}> */
    private function freeSlotsOn(int $companyId, Carbon $day, int $durationM, string $tz, int $wanted): array
    {
        $free = [];
        foreach ($this->dailySlots($companyId, $day, $durationM) as $slot) {
            $start = Date::parse($slot['start'])->setTimezone($tz);
            $end = Date::parse($slot['end'])->setTimezone($tz);
            if ($this->hasConflict($companyId, $start, $end)) {
                continue;
            }

            $free[] = ['start' => $start->toIso8601String(), 'end' => $end->toIso8601String(), 'time_label' => $start->format('D M j, g:i A')];
            if (count($free) >= $wanted) {
                break;
            }
        }

        return $free;
    }

    /** Another job on the calendar runs into [start, end); both bounds go to the query in UTC, as scheduled_at is stored. */
    private function overlapsABooking(?int $companyId, Carbon $start, Carbon $end, ?int $excludeAppointmentId): bool
    {
        $query = Appointment::query()
            ->whereNotNull('scheduled_at')
            ->whereNotIn('status', $this->freesTheSlot())
            ->where('scheduled_at', '<', $end->copy()->utc())
            ->where('scheduled_at', '>=', $start->copy()->utc()->subHours($this->lookbackHoursFor($companyId)));
        if ($companyId !== null && $companyId !== 0) {
            $query->where('company_id', $companyId);
        }

        if ($excludeAppointmentId !== null) {
            $query->whereKeyNot($excludeAppointmentId);
        }

        return $query->get(['scheduled_at', 'time_estimate_minutes'])->contains(function (Appointment $job) use ($companyId, $start, $end): bool {
            $minutes = Typed::int($job->time_estimate_minutes);
            $jobStart = $job->scheduled_at;

            return $jobStart instanceof Carbon && $jobStart->lt($end)
                && $this->workEnd($companyId, $jobStart, $minutes !== 0 ? $minutes : 60)->gt($start);
        });
    }

    private function busyOnGoogle(?User $user, Carbon $start, Carbon $end): bool
    {
        if (! $user instanceof User || ! $user->hasGoogleCalendarConnected()) {
            return false;
        }

        $this->calendarService->syncIfStale($user);

        return $user->syncedCalendarEvents()
            ->where('start_at', '<', $end->copy()->utc())
            ->where('end_at', '>', $start->copy()->utc())
            ->where('status', '!=', 'cancelled')
            ->exists();
    }

    /**
     * The company and its weekly row, read once per company.
     *
     * @return array{0: ?Company, 1: ?ProviderAvailability}
     */
    private function scheduleFor(int $companyId): array
    {
        return $this->scheduleCache[$companyId] ??= [Company::query()->find($companyId), ProviderAvailability::weeklyRow($companyId)];
    }

    /** How far back to scan for this company: past its longest booking, measured and cached. */
    private function lookbackHoursFor(?int $companyId): int
    {
        return $this->lookbackCache[$companyId ?? 'all'] ??= (static function () use ($companyId): int {
            $query = Appointment::query();
            if ($companyId !== null && $companyId !== 0) {
                $query->where('company_id', $companyId);
            }

            return max(self::MINIMUM_LOOKBACK_HOURS, (int) ceil(Typed::int($query->max('time_estimate_minutes')) / 60));
        })();
    }

    /**
     * Statuses that do not own their slot; config/constants.php says why 'rescheduled' is not among them.
     *
     * @return list<string>
     */
    private function freesTheSlot(): array
    {
        $statuses = Config::array('constants.appointment_frees_slot', ['cancelled', 'completed', 'work_complete', 'declined']);

        return array_values(array_filter($statuses, is_string(...)));
    }
}
