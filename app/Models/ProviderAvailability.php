<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToListing;
use App\Support\Typed;
use App\Support\WorkingDay;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Override;

/**
 * A pro's hours: `slots` is the schedule they declared and `busy_slots` what is booked or blocked inside
 * it, never the other way round. A row with no date is the weekly one; a dated row overrides that day.
 */
class ProviderAvailability extends Model
{
    use BelongsToCompany;
    use BelongsToListing;

    protected $fillable = [
        'company_id', 'listing_id', 'date', 'slots', 'busy_slots', 'is_active', 'is_generated', 'work_days', 'vacation_days',
    ];

    /** The company's weekly row, created if it is not there and never emptied when it is. */
    public static function ensureGlobal(int $companyId, ?int $listingId = null): self
    {
        $row = self::query()->firstOrCreate(
            ['company_id' => $companyId, 'listing_id' => $listingId, 'date' => null, 'is_generated' => true],
            ['is_active' => true, 'slots' => [], 'busy_slots' => []],
        );
        if (! $row->is_active) {
            $row->forceFill(['is_active' => true])->save();
        }

        return $row;
    }

    /** The company's weekly row, when it has one; reading never creates it. */
    public static function weeklyRow(int $companyId): ?self
    {
        return self::query()->where('company_id', $companyId)->whereNull('date')->where('is_generated', true)->first();
    }

    /** Holds an hour for an appointment, once per appointment: busy_slots only, the declared schedule stays. */
    public function markAsBusy(string $startIso, int $durationM = 60, ?int $appointmentId = null): void
    {
        $start = Date::parse($startIso);
        $busy = $this->busyEntries();
        $held = array_any($busy, fn (mixed $slot): bool => $this->isTheSameReservation($slot, $start, $appointmentId));
        if (! $held) {
            $busy[] = array_filter([
                'start' => $start->toIso8601String(),
                'end' => $start->copy()->addMinutes($durationM)->toIso8601String(),
                'reason' => 'appointment',
                'appointment_id' => $appointmentId,
            ], static fn (mixed $value): bool => $value !== null);
        }

        $this->update(['busy_slots' => $busy]);
    }

    /** Hands back the hour a job held; a block the pro wrote themselves is never released. */
    public function releaseBusySlot(string $startIso, ?int $appointmentId = null): void
    {
        $start = Date::parse($startIso);
        $busy = $this->busyEntries();
        $left = array_values(array_filter($busy, fn (mixed $slot): bool => ! $this->isTheSameReservation($slot, $start, $appointmentId)));
        if (count($left) !== count($busy)) {
            $this->update(['busy_slots' => $left]);
        }
    }

    /**
     * The busy entries after a client saves its own list: every job's entry stays as the server booked it, and the
     * client's other entries (its blocks) replace the old ones. A list the client did not send keeps the old blocks.
     *
     * @param  list<mixed>|null  $sent
     * @return list<mixed>
     */
    public function busySlotsWith(?array $sent): array
    {
        $isJob = static fn (mixed $slot): bool => is_array($slot) && ($slot['reason'] ?? null) === 'appointment';
        $jobs = array_filter($this->busyEntries(), $isJob);
        $blocks = array_filter($sent ?? $this->busyEntries(), static fn (mixed $slot): bool => is_array($slot) && ! $isJob($slot));

        return [...array_values($jobs), ...array_values($blocks)];
    }

    /** @return list<array<array-key, mixed>> the booked and blocked entries, each an array */
    public function busySlots(): array
    {
        return array_values(array_filter($this->busyEntries(), is_array(...)));
    }

    /**
     * The hours declared for the day: none when it is not a work day or the pro is away, the default day when they
     * declared none.
     *
     * @return list<array<array-key, mixed>>
     */
    public function hoursOn(Carbon $day): array
    {
        $workDays = is_array($this->work_days) ? array_map(Typed::int(...), $this->work_days) : [1, 2, 3, 4, 5];
        $away = is_array($this->vacation_days) ? $this->vacation_days : [];
        if (! in_array($day->dayOfWeekIso, $workDays, true) || in_array($day->toDateString(), $away, true)) {
            return [];
        }

        $declared = is_array($this->slots) ? array_values(array_filter($this->slots, is_array(...))) : [];

        return $declared !== [] ? $declared : WorkingDay::DEFAULT_HOURS;
    }

    /**
     * A booked or blocked hour overlaps [start, end). The hold of a job that was called off is free again, and so is
     * the moving job's own: by its id, or on a hold written before holds kept one, by the hour it occupies.
     */
    public function holdsAnHourIn(Carbon $start, Carbon $end, ?int $movingId = null): bool
    {
        $holds = array_values(array_filter($this->busySlots(), static fn (array $hold): bool => is_string($hold['start'] ?? null) && is_string($hold['end'] ?? null)));
        $jobIds = array_values(array_filter(array_map(static fn (array $hold): int => Typed::int($hold['appointment_id'] ?? null), $holds), static fn (int $id): bool => $id > 0));
        $freed = $jobIds === [] ? [] : Appointment::query()->whereKey($jobIds)->whereIn('status', ['cancelled', 'declined'])->pluck('id')->all();
        if ($movingId !== null) {
            $freed[] = $movingId;
        }

        $movingAt = $movingId !== null ? Appointment::query()->find($movingId)?->scheduled_at : null;

        return array_any($holds, static fn (array $hold): bool => ! self::freedHold($hold, $freed, $movingAt)
            && Date::parse(Typed::string($hold['start']))->lt($end) && Date::parse(Typed::string($hold['end']))->gt($start));
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'slots' => 'array',
            'busy_slots' => 'array',
            'is_active' => 'boolean',
            'is_generated' => 'boolean',
            'work_days' => 'array',
            'vacation_days' => 'array',
        ];
    }

    /**
     * A hold that does not block the hour: its job was called off, or it is the job being moved.
     *
     * @param  array<mixed>  $hold
     * @param  array<mixed>  $freed
     */
    private static function freedHold(array $hold, array $freed, ?Carbon $movingAt): bool
    {
        $heldFor = isset($hold['appointment_id']) ? Typed::int($hold['appointment_id']) : null;

        return ($heldFor !== null && in_array($heldFor, $freed, true)) || ($movingAt instanceof Carbon && Date::parse(Typed::string($hold['start'] ?? null))->equalTo($movingAt));
    }

    /** @return list<mixed> */
    private function busyEntries(): array
    {
        return is_array($this->busy_slots) ? array_values($this->busy_slots) : [];
    }

    /** By appointment id when both have one, the only way to tell two jobs at one hour apart; by start time otherwise. */
    private function isTheSameReservation(mixed $slot, Carbon $start, ?int $appointmentId): bool
    {
        if (! is_array($slot) || ($slot['reason'] ?? null) !== 'appointment' || ! is_string($slot['start'] ?? null)) {
            return false;
        }

        $mine = $slot['appointment_id'] ?? null;
        if ($appointmentId !== null && is_numeric($mine)) {
            return (int) $mine === $appointmentId;
        }

        return Date::parse($slot['start'])->equalTo($start);
    }
}
