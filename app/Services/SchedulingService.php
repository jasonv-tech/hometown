<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ChatThread;
use App\Models\Company;
use App\Models\Listing;
use App\Models\ListingPackage;
use App\Models\User;
use App\Support\Timezone;
use App\Support\Typed;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;

class SchedulingService
{
    /** @return array<array-key, mixed> */
    public function proposeTimes(
        ?int $listingId = null,
        int $count = 15,
        ?int $packageId = null,
        ?int $durationMOverride = null,
        ?int $companyId = null,
        ?User $forClient = null,
        ?ChatThread $conversation = null,
    ): array {
        $durationM = 60;
        $company = null;

        if (($listingId ?? 0) !== 0) {
            $listing = Listing::with('company', 'packages')->find($listingId);
            if ($listing !== null) {
                $companyId = $listing->company_id;
                $company = $listing->company;
                $durationM = $this->resolveDurationMinutes($listing, $packageId, $durationMOverride);
            }
        } elseif (($companyId ?? 0) !== 0) {
            $company = Company::find($companyId);
            $durationM = $durationMOverride ?? 60;
        }

        $availability = resolve(AvailabilityService::class);
        $tz = $company?->tz() ?? Timezone::BUSINESS;

        // Lead time: the contractor's configured minimum notice when set (4 hours to 4 days, e.g. HVAC pros who take
        // emergencies), otherwise the legacy default of 4 business days, no same-day surprises and slots the contractor
        // can realistically service. None while the owner asks. The owner talking to the customer does not lift it: a
        // time they agree is booked as agreed, but what Homie offers keeps the notice (Rosa, 6-nov: Monday from Friday).
        $leadMinutes = $company?->min_lead_minutes;
        $from = match (true) {
            $conversation?->ownerHasAuthority() === true => now($tz),
            $leadMinutes !== null => now($tz)->addMinutes($leadMinutes),
            default => $availability->addBusinessDays(today(), 4),
        };

        $slots = $availability->nextAvailableSlots($companyId, $durationM, $count * 2, $from);

        // Filter slots that conflict with client's Google Calendar
        if ($forClient instanceof User && $forClient->hasGoogleCalendarConnected()) {
            $slots = array_values(array_filter($slots, function (array $slot) use ($forClient, $availability): bool {
                $start = Date::parse($slot['start']);
                $end = Date::parse($slot['end']);

                return ! $availability->clientHasConflict($forClient, $start, $end);
            }));
        }

        // Never a stale slot, and never one inside the notice: the search starts on $from's day, not at its hour.
        $now = now();
        $slots = array_values(array_filter($slots, function (array $slot) use ($now, $from): bool {
            if (! Typed::given($slot['start'])) {
                return false;
            }

            $start = Date::parse($slot['start']);

            return $start->gt($now) && $start->gte($from);
        }));

        // Return only the requested count
        return array_slice($slots, 0, $count);
    }

    public function validateSlot(
        ?int $listingId,
        Carbon $start,
        ?int $durationM = 60,
        ?int $packageId = null,
        ?int $durationMOverride = null
    ): bool {
        $companyId = null;

        if (($listingId ?? 0) !== 0) {
            $listing = Listing::with('packages')->find($listingId);
            $companyId = $listing?->company_id;
            $durationM = $this->resolveDurationMinutes($listing, $packageId, $durationMOverride, $durationM ?? 60);
        } else {
            $durationM = $durationMOverride ?? ($durationM ?? 60);
        }

        $end = $start->copy()->addMinutes($durationM);
        $availability = resolve(AvailabilityService::class);

        return ! $availability->hasConflict($companyId, $start, $end);
    }

    private function resolveDurationMinutes(
        ?Listing $listing,
        ?int $packageId = null,
        ?int $durationMOverride = null,
        ?int $fallbackIfNone = null
    ): int {
        if (! is_null($durationMOverride) && $durationMOverride > 0) {
            return max(15, $durationMOverride);
        }

        $hours = $listing instanceof Listing ? $this->packageHours($listing, $packageId) : 0;
        if ($hours !== 0) {
            return max(30, $hours * 60);
        }

        return ($fallbackIfNone ?? 0) !== 0 ? max(15, (int) $fallbackIfNone) : 60;
    }

    /** The hours of the package asked for, or of the listing's first one; 0 when it gives none. */
    private function packageHours(Listing $listing, ?int $packageId): int
    {
        $pkg = ($packageId ?? 0) !== 0 ? ListingPackage::where('listing_id', $listing->id)->find($packageId) : null;
        $pkg ??= $listing->packages->first();

        return (int) ($pkg->time_estimate_hours ?? 0);
    }
}
