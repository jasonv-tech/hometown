<?php

declare(strict_types=1);

namespace App\Services\Calendar;

use App\Models\Appointment;
use App\Models\User;
use App\Support\Timezone;
use App\Support\Typed;
use Illuminate\Support\Facades\Config;

/** What a booking puts on a Google calendar: its title, the lines under it and its hours. */
final class CalendarEventFor
{
    public static function title(Appointment $appointment): string
    {
        return 'Hometown Workforce: '.($appointment->listing->title ?? 'Service Appointment');
    }

    public static function description(Appointment $appointment): string
    {
        $price = Typed::float($appointment->price);
        $details = Typed::string($appointment->details);
        $lines = [
            'Service booked through Hometown Workforce',
            '',
            ...($appointment->listing !== null ? ['Service: '.$appointment->listing->title] : []),
            ...($appointment->package !== null ? ['Package: '.$appointment->package->title] : []),
            ...($appointment->company !== null ? ['Provider: '.$appointment->company->name] : []),
            ...($price !== 0.0 ? ['Price: $'.number_format($price, 2)] : []),
            ...($details !== '' ? ['', 'Details: '.$details] : []),
            '',
            'Manage your appointment at: '.Config::string('app.url')."/appointments/{$appointment->id}",
        ];

        return implode("\n", $lines);
    }

    /**
     * The start and the end in the calendar owner's zone, or null for a request with no time yet.
     *
     * @return array{start: array{dateTime: string, timeZone: string}, end: array{dateTime: string, timeZone: string}}|null
     */
    public static function hours(Appointment $appointment, User $owner): ?array
    {
        $start = $appointment->scheduled_at;
        if ($start === null) {
            return null;
        }

        $zone = Typed::filled($owner->timezone) ?? Timezone::DEFAULT;
        $minutes = $appointment->time_estimate_minutes ?? 60;

        return [
            'start' => ['dateTime' => $start->toRfc3339String(), 'timeZone' => $zone],
            'end' => ['dateTime' => $start->copy()->addMinutes($minutes)->toRfc3339String(), 'timeZone' => $zone],
        ];
    }
}
