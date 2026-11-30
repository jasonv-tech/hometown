<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Company;
use App\Models\ProviderAvailability;
use App\Support\QuietHours;
use App\Support\Timezone;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * No alerts at night, in the receiver's own time: held until the window opens, never dropped. The window follows the
 * pro's working hours with an hour either side (a pro on 9 to 4 hears nothing from 5pm to 8am), or the times they picked.
 */
trait KeepsQuietHours
{
    /** Whether the moment falls in this person's quiet window; off when they switched it off. */
    public function isQuietAt(?CarbonInterface $at = null): bool
    {
        if (! $this->quiet_hours_enabled) {
            return false;
        }

        [$start, $end] = $this->quietWindow();

        return QuietHours::covers($start, $end, $this->quietClock($at));
    }

    /** When the window next opens, or null when the moment is not inside it. */
    public function quietOpensAt(?CarbonInterface $at = null): ?CarbonImmutable
    {
        return $this->isQuietAt($at) ? QuietHours::nextOpening($this->quietClock($at), $this->quietWindow()[1])->utc() : null;
    }

    /** How long to hold a notification, in seconds: 0 when it can go out now. */
    public function quietHoldSeconds(?CarbonInterface $at = null): int
    {
        $opening = $this->quietOpensAt($at);

        return $opening instanceof CarbonImmutable ? QuietHours::secondsUntil($opening, $at) : 0;
    }

    /** When their day starts on the date of the moment, or the moment itself if that is later: what the morning agenda waits for. */
    public function dayStartsAt(?CarbonInterface $at = null): CarbonImmutable
    {
        $local = $this->quietClock($at);
        $end = $this->quietWindow()[1];
        // setTime, not addMinutes: on the day the clocks fall back, midnight plus 480 minutes is 7:00.
        $opening = $local->startOfDay()->setTime(intdiv($end, 60), $end % 60);

        return ($opening->lessThan($local) ? $local : $opening)->utc();
    }

    /** @return array{int, int} the window's start and end, minutes from local midnight */
    public function quietWindow(): array
    {
        $hours = $this->quietFollowsHours() ? $this->workingHours() : null;
        if ($hours !== null) {
            return [min(1439, $hours[1] + QuietHours::MARGIN), max(0, $hours[0] - QuietHours::MARGIN)];
        }

        return [(int) ($this->quiet_start ?? QuietHours::DEFAULT_START), (int) ($this->quiet_end ?? QuietHours::DEFAULT_END)];
    }

    public function quietFollowsHours(): bool
    {
        return (bool) ($this->quiet_follows_hours ?? true);
    }

    /**
     * The earliest start and latest end of the weekly hours set in the app, the same rows the booking calendar reads.
     *
     * @return array{int, int}|null minutes from midnight; null without hours or a business
     */
    public function workingHours(): ?array
    {
        if (! $this->exists) {
            return null;
        }

        $companyIds = Company::query()->where('owner_id', $this->id)->where('is_admin', false)->pluck('id');
        $slots = $companyIds->isEmpty() ? [] : ProviderAvailability::query()->whereIn('company_id', $companyIds)->whereNull('date')
            ->where('is_generated', true)->where('is_active', true)->get()
            ->flatMap(static fn (ProviderAvailability $row): array => is_array($row->slots) ? $row->slots : [])->all();

        return QuietHours::span($slots);
    }

    /** The window in effect as the app reads it, without saving: older apps read quiet_start and quiet_end. */
    public function presentQuietHours(): static
    {
        [$start, $end] = $this->quietWindow();

        $this->setAttribute('quiet_start', $start);
        $this->setAttribute('quiet_end', $end);
        $this->setAttribute('quiet_follows_hours', $this->quietFollowsHours());
        $this->setAttribute('work_hours', $this->workingHours());

        return $this;
    }

    /** Working hours live on the business clock, so a window made from them is read there; otherwise on the person's own. */
    private function quietClock(?CarbonInterface $at): CarbonImmutable
    {
        $instant = $at instanceof CarbonInterface ? CarbonImmutable::parse($at) : CarbonImmutable::now();
        $zone = $this->quietFollowsHours() && $this->workingHours() !== null ? Timezone::BUSINESS : ($this->timezone ?? Timezone::DEFAULT);

        return $instant->setTimezone($zone);
    }
}
