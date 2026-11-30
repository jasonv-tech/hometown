<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Company;
use App\Support\Typed;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Date;

/** The pro's jobs as a calendar feed their phone's calendar subscribes to, behind the company's secret token. */
final class IcsCalendarController extends Controller
{
    public function __invoke(Company $company, string $token): Response
    {
        $expected = $company->ics_token;
        abort_unless(is_string($expected) && $expected !== '' && hash_equals($expected, $token), 404);

        // An appointment has a start (scheduled_at) and a length, not start and end columns.
        $appointments = Appointment::query()->where('company_id', $company->id)
            // Booked or under way, a moved job included.
            ->whereIn('status', [...Appointment::BOOKED, ...Appointment::UNDER_WAY])
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '>=', Date::now()->subDays(7))
            ->where('scheduled_at', '<=', Date::now()->addDays(60))
            ->with('listing:id,title')
            ->orderBy('scheduled_at')
            ->limit(200)
            ->get();

        return response($this->buildIcal($company, $appointments->all()), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$company->name}-calendar.ics\"",
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    /** @param  array<array-key, Appointment>  $appointments */
    private function buildIcal(Company $company, array $appointments): string
    {
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Hometown//Hometown Workforce//EN', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH', 'X-WR-CALNAME:'.($company->name ?? 'Hometown')];
        foreach ($appointments as $appt) {
            array_push($lines, ...$this->event($appt));
        }

        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", $lines);
    }

    /**
     * One job as an event; none for a job with no time. A request the pro has not accepted yet is tentative.
     *
     * @return list<string>
     */
    private function event(Appointment $appt): array
    {
        $startsAt = $appt->scheduled_at?->copy()->utc();
        if ($startsAt === null) {
            return [];
        }

        $minutes = Typed::int($appt->time_estimate_minutes);
        $description = $this->escape(Typed::string($appt->service_description));
        $location = $this->escape(Typed::string($appt->service_address));

        return [
            'BEGIN:VEVENT',
            "UID:appt-{$appt->id}@hometown.wf",
            'DTSTART:'.$startsAt->format('Ymd\THis\Z'),
            'DTEND:'.$startsAt->copy()->addMinutes($minutes !== 0 ? $minutes : 60)->format('Ymd\THis\Z'),
            'SUMMARY:'.$this->escape(Typed::filled($appt->display_service_title) ?? 'Job'),
            ...($description !== '' ? ["DESCRIPTION:{$description}"] : []),
            ...($location !== '' ? ["LOCATION:{$location}"] : []),
            'STATUS:'.($appt->status === 'pending' ? 'TENTATIVE' : 'CONFIRMED'),
            'END:VEVENT',
        ];
    }

    private function escape(string $text): string
    {
        return str_replace(["\n", "\r", ',', ';'], ['\\n', '', '\\,', '\\;'], $text);
    }
}
