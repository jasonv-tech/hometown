<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\ProviderAvailability;
use App\Notifications\AppointmentNotifier;
use App\Support\Typed;
use Carbon\Carbon;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Validator;

class ContractorCalendarController extends Controller
{
    /**
     * Show contractor's calendar management page
     */
    public function index(Request $request): Factory|View
    {
        $user = $this->actor($request);
        $company = $user->companies()->first();

        if (($company === null)) {
            $availability = [
                'global' => ['work_days' => [1, 2, 3, 4, 5], 'slots' => []],
                'dates' => [],
            ];
            $noCompany = true;

            return view('web.portal.contractor.calendar', ['availability' => $availability, 'noCompany' => $noCompany]);
        }

        $availability = $this->availabilityOf($company);

        $noCompany = false;

        $jobs = $this->jobsOf($company);

        return view('web.portal.contractor.calendar', ['availability' => $availability, 'noCompany' => $noCompany, 'jobs' => $jobs]);
    }

    /**
     * The pro's working days and hours. Days are ISO, Monday 1 to Sunday 7, as
     * Homie books by and the app saves. The same row keeps the days off and
     * the blocked times the app sets: saving the hours leaves them as they are.
     */
    public function updateGlobal(Request $request): JsonResponse
    {
        Validator::validate($request->all(), [
            'work_days' => ['nullable', 'array'],
            'work_days.*' => ['integer', 'between:1,7'],
            'slots' => ['nullable', 'array'],
        ]);

        $user = $this->actor($request);
        $company = $user->companies()->first();
        abort_unless($company !== null, 403);

        $availability = ProviderAvailability::firstOrNew([
            'company_id' => $company->id,
            'listing_id' => null,
            'date' => null,
            'is_generated' => true,
        ], ['vacation_days' => [], 'busy_slots' => []]);
        $availability->fill([
            'work_days' => array_values(array_unique(array_map(Typed::int(...), Typed::list($request->input('work_days'))))),
            'slots' => $request->slots ?? [],
            'is_active' => true,
        ])->save();

        return response()->json(['success' => true, 'availability' => $availability]);
    }

    /**
     * The business's weekly hours and its dated changes for the next thirty days.
     *
     * @return array{global: array{work_days: array<mixed>, slots: array<mixed>}, dates: array<int, array{id: int<0, max>, date: Carbon|null, is_active: bool, vacation_days: array<mixed>}>}
     */
    private function availabilityOf(Company $company): array
    {
        // Get global availability settings
        $globalAvailability = ProviderAvailability::where('company_id', $company->id)
            ->whereNull('listing_id')
            ->whereNull('date')
            ->where('is_generated', true)
            ->first();

        // Get upcoming specific dates (next 30 days)
        $startDate = Date::today();
        $endDate = Date::today()->addDays(30);

        $dateAvailabilities = ProviderAvailability::where('company_id', $company->id)
            ->whereNotNull('date')
            ->whereBetween('date', [$startDate, $endDate])
            ->orderBy('date')
            ->get();

        // Format availability data for frontend
        $availability = [
            'global' => $globalAvailability !== null ? [
                'work_days' => $globalAvailability->work_days ?? [1, 2, 3, 4, 5],
                'slots' => $globalAvailability->slots ?? [],
            ] : [
                'work_days' => [1, 2, 3, 4, 5],
                'slots' => [
                    ['start' => '09:00', 'end' => '10:00'],
                    ['start' => '10:00', 'end' => '11:00'],
                    ['start' => '11:00', 'end' => '12:00'],
                    ['start' => '14:00', 'end' => '15:00'],
                    ['start' => '15:00', 'end' => '16:00'],
                    ['start' => '16:00', 'end' => '17:00'],
                ],
            ],
            'dates' => $dateAvailabilities->map(fn (ProviderAvailability $avail): array => [
                'id' => $avail->id,
                'date' => $avail->date,
                'is_active' => $avail->is_active,
                'vacation_days' => $avail->vacation_days ?? [],
            ])->all(),
        ];

        return $availability;
    }

    /**
     * The business's jobs for the calendar, with whether each customer can be reached.
     *
     * @return Collection<int, array{id: int<0, max>, title: string|null, customer: string|null, scheduled_at: string|null, status: string, past_due: bool, earlier_today: bool, texts_off: bool}>
     */
    private function jobsOf(Company $company): Collection
    {
        // The jobs themselves, two months back and six ahead, for the month grid and the day list.
        $jobs = Appointment::where('company_id', $company->id)
            ->whereNotIn('status', ['cancelled', 'declined'])
            ->whereBetween('scheduled_at', [now()->subMonths(2), now()->addMonths(6)])
            ->withWhoItIsFor()
            ->orderBy('scheduled_at')
            ->limit(500)
            ->get();
        // A customer who replied STOP is called about their job, not texted.
        $reach = resolve(AppointmentNotifier::class)->reach($jobs);

        return $jobs
            ->map(fn (Appointment $job): array => [
                'id' => $job->id,
                'title' => $job->display_service_title,
                // A job booked by text is filed under the pro: its customer is the CRM record.
                'customer' => $job->customerLabel(),
                'scheduled_at' => $job->scheduled_at?->toIso8601String(),
                'status' => $job->status,
                'past_due' => $job->isToClose(),
                'earlier_today' => $job->isEarlierToday(),
                'texts_off' => $reach[$job->id]['texts_off'] ?? false,
            ]);
    }
}
