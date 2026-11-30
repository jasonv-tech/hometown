<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\ProviderAvailability;
use App\Support\Timezone;
use App\Support\Typed;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    /**
     * A week of jobs, from the day asked for (today unless one is named), in the
     * days where the business is. The page moves a week at a time and sends where
     * to start; with no end, or one before the start, the end is six days after it.
     */
    public function index(Request $request): Response
    {
        $zone = Timezone::BUSINESS;
        $day = fn (mixed $date): ?Carbon => rescue(fn (): ?Carbon => Date::createFromFormat('Y-m-d', Typed::string($date), $zone)?->startOfDay(), null, false);
        $start = $day($request->query('start')) ?? Date::now($zone)->startOfDay();
        $end = ($day($request->query('end')) ?? $start->copy()->addDays(6))->endOfDay();
        if ($end->lt($start)) {
            $end = $start->copy()->addDays(6)->endOfDay();
        }

        $events = Appointment::withWhoItIsFor()
            ->with('company:id,name,owner_id')
            ->scheduledWithin($start, $end)
            ->oldest('scheduled_at')
            ->get()
            ->map(fn (Appointment $a): array => [
                'id' => $a->id,
                'title' => Typed::filled($a->display_service_title) ?? 'Appointment',
                'start' => $a->scheduled_at?->toIso8601String(),
                'end' => $a->scheduled_at?->copy()->addMinutes($a->time_estimate_minutes ?? 60)->toIso8601String(),
                // A job booked by text is filed under the pro: its customer is the pro's record of them.
                'customer' => $a->customerLabel() ?? 'Customer',
                'contractor' => $a->company->name ?? 'Unassigned',
                'status' => $a->status,
            ]);

        return Inertia::render('calendar/index', [
            'events' => $events,
            'range' => ['start' => $start->toDateString(), 'end' => $end->toDateString()],
        ]);
    }

    public function contractor(Request $request): Response
    {
        $companyId = Typed::id($request->integer('company_id'));

        $companies = Company::query()
            ->where('is_active', true)
            ->where('is_admin', false)
            ->orderBy('name')
            ->get(['id', 'name', 'zipcode']);

        $selected = ($companyId ?? 0) !== 0 ? Company::find($companyId) : null;

        // The next 30 days where the business is, from this morning there.
        $from = Date::now(Timezone::BUSINESS)->startOfDay();
        $to = $from->copy()->addDays(30)->endOfDay();

        $appointments = ($companyId ?? 0) !== 0
            ? Appointment::withWhoItIsFor()
                ->where('company_id', $companyId)
                ->scheduledWithin($from, $to)
                ->oldest('scheduled_at')
                ->get()
                ->map(fn (Appointment $a): array => [
                    'id' => $a->id,
                    'title' => Typed::filled($a->display_service_title) ?? 'Appointment',
                    'scheduled_at' => $a->scheduled_at?->toIso8601String(),
                    'duration_minutes' => $a->time_estimate_minutes ?? 60,
                    'customer' => $a->customerLabel() ?? 'Customer',
                    'status' => $a->status,
                ])
            : collect();

        return Inertia::render('calendar/contractor', [
            'companies' => $companies,
            'selected_company' => $selected,
            'appointments' => $appointments,
            'range' => ['start' => $from->toDateString(), 'end' => $to->toDateString()],
        ]);
    }

    public function availability(Request $request): Response
    {
        $companyId = Typed::id($request->integer('company_id'));

        $companies = Company::query()
            ->where('is_active', true)
            ->where('is_admin', false)
            ->orderBy('name')
            ->get(['id', 'name']);

        $records = ($companyId ?? 0) !== 0
            ? ProviderAvailability::query()
                ->where('company_id', $companyId)
                ->orderByRaw('date IS NULL DESC')
                ->orderBy('date')
                ->limit(50)
                ->get()
                // The day as a plain date: serialised as midnight UTC it reads as the day before in Mississippi.
                ->map(fn (ProviderAvailability $r): array => [
                    'id' => $r->id,
                    'date' => $r->date?->toDateString(),
                    'is_active' => $r->is_active,
                    'work_days' => $r->work_days,
                    'vacation_days' => $r->vacation_days,
                    'slots' => $r->slots,
                ])
            : collect();

        return Inertia::render('calendar/availability', [
            'companies' => $companies,
            'selected_company_id' => $companyId,
            'records' => $records,
        ]);
    }
}
