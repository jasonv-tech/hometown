<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Contractor;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\User;
use App\Support\Timezone;
use App\Support\Typed;
use App\Support\ValidInput;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class EarningsController extends Controller
{
    public function index(Request $request): JsonResponse|View
    {
        $user = $request->user();
        $company = $user?->companies()->first();

        $period = in_array($request->input('period'), ['7d', '30d', '90d', 'ytd'], true)
            ? $request->input('period')
            : '30d';
        [$from, $to] = $this->resolveRange($period);

        if (($company === null)) {
            $payload = [
                'period' => $period,
                'range' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
                'series' => [],
                'byService' => [],
                'totals' => ['earned' => 0.0, 'jobsCompleted' => 0, 'avgPerJob' => null, 'unpricedJobs' => 0],
                'noCompany' => true,
            ];

            return $request->wantsJson() ? response()->json($payload) : view('web.portal.contractor.earnings', $payload);
        }

        $payload = $this->earningsOf($company, $from, $to, $period, $user);

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return view('web.portal.contractor.earnings', $payload);
    }

    /** The monthly target the pro set, in whole dollars; the dashboard measures this month against it. */
    public function saveGoal(Request $request): JsonResponse
    {
        $data = ValidInput::of($request->all(), ['goal' => ['required', 'integer', 'min:0', 'max:10000000']]);
        $user = $this->actor($request);

        $progress = $user->contractorOnboardingProgress ?? $user->onboardingProgress;
        abort_if($progress === null, 409, 'Finish setting up your business first.');
        $progress->forceFill(['monthly_income_goal' => Typed::id($data['goal'] ?? null)])->save();

        return response()->json(['goal' => $this->goalOf($user->refresh())]);
    }

    /**
     * What the business earned in the period: by day, by service, and per job.
     *
     * @param  '30d'|'7d'|'90d'|'ytd'  $period
     * @return array{period: '30d'|'7d'|'90d'|'ytd', range: array{from: string, to: string}, series: array<int, array{date: string, earned: float}>, byService: array<int, array{title: string, revenue: float, jobs: int<0, max>, unpriced: int<0, max>}>, totals: array{earned: float, jobsCompleted: int<0, max>, avgPerJob: float|null, unpricedJobs: int<0, max>}, goal: int|null, noCompany: false}
     */
    private function earningsOf(Company $company, CarbonImmutable $from, CarbonImmutable $to, string $period, User $user): array
    {
        // One set of jobs for every number on the page: the jobs done in the period,
        // named by what was booked (Homie's jobs have no listing), each on its day in Mississippi.
        $jobs = Appointment::query()
            ->where('company_id', $company->id)
            ->where('status', 'completed')
            ->whereBetween('scheduled_at', [$from->utc(), $to->utc()])
            ->with('listing:id,title')
            ->get(['id', 'listing_id', 'service_title', 'price', 'scheduled_at']);

        $series = $jobs
            ->groupBy(fn (Appointment $job): string => $job->scheduled_at?->copy()->setTimezone(Timezone::BUSINESS)->toDateString() ?? '')
            ->sortKeys()
            ->map(fn (Collection $day, string $date): array => ['date' => $date, 'earned' => Typed::float($day->sum('price'))])
            ->values()
            ->all();

        // A job finished with only an estimate has no price yet: counted as done, not as money,
        // and the page says so where it would otherwise read $0 (the home page's rule).
        $noPrice = fn (Appointment $job): bool => (float) $job->price <= 0;
        $byService = $jobs
            ->groupBy(fn (Appointment $job): string => $job->display_service_title !== null && $job->display_service_title !== '' ? $job->display_service_title : 'Untitled')
            ->map(fn (Collection $group, string $title): array => ['title' => $title, 'revenue' => Typed::float($group->sum('price')), 'jobs' => $group->count(), 'unpriced' => $group->filter($noPrice)->count()])
            ->sortByDesc('revenue')
            ->values()
            ->all();

        $totalEarned = Typed::float($jobs->sum('price'));
        $jobsCompleted = $jobs->count();
        $unpricedJobs = $jobs->filter($noPrice)->count();
        $pricedJobs = $jobsCompleted - $unpricedJobs;
        $avgPerJob = $pricedJobs > 0 ? $totalEarned / $pricedJobs : null;

        return [
            'period' => $period,
            'range' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'series' => $series,
            'byService' => $byService,
            'totals' => [
                'earned' => $totalEarned,
                'jobsCompleted' => (int) $jobsCompleted,
                'avgPerJob' => $avgPerJob,
                'unpricedJobs' => $unpricedJobs,
            ],
            'goal' => $this->goalOf($user),
            'noCompany' => false,
        ];
    }

    private function goalOf(User $user): ?int
    {
        $goal = ($user->contractorOnboardingProgress ?? $user->onboardingProgress)?->monthly_income_goal;

        return ($goal ?? 0) !== 0 ? (int) $goal : null;
    }

    /**
     * The period in days where the business is, from the start of its first day to now.
     *
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    private function resolveRange(string $period): array
    {
        $to = CarbonImmutable::now(Timezone::BUSINESS);
        $from = match ($period) {
            '7d' => $to->subDays(7),
            '90d' => $to->subDays(90),
            'ytd' => $to->startOfYear(),
            default => $to->subDays(30),
        };

        return [$from->startOfDay(), $to];
    }
}
