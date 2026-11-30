<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Actions\Contractors\FinishOnboardingWhenReadyAction;
use App\Actions\Gamification\ReadRankAction;
use App\Actions\Portal\ListPastDueJobsAction;
use App\Actions\Portal\ListRecentReviewsAction;
use App\Actions\Portal\ListUpcomingJobsAction;
use App\Actions\Portal\ReadBookingUrlAction;
use App\Actions\Portal\ReadCrmWidgetsAction;
use App\Actions\Portal\ReadDashboardStatsAction;
use App\Actions\Portal\ReadWeekAheadAction;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Client\AppointmentsController;
use App\Http\Controllers\Web\Client\DashboardController;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\QuestDefinition;
use App\Models\User;
use App\Models\UserBadge;
use App\Models\UserRank;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;

/** The portal's home pages: the pro's dashboard, quests and onboarding, the client's home and jobs, and the guide. */
final class PortalController extends Controller
{
    public function __construct(private readonly ReadRankAction $rank) {}

    public function platformGuide(): Factory|View
    {
        return view('web.portal.guide');
    }

    public function contractorDashboard(Request $request, FinishOnboardingWhenReadyAction $onboarding, ReadCrmWidgetsAction $crm): Factory|View|RedirectResponse|Redirector
    {
        $user = $this->actor($request);
        // An admin lands on the admin panel, a client on their own home.
        if ($user->isAdmin()) {
            return redirect('/dashboard/v2');
        }

        if ($user->is_contractor !== true) {
            return redirect('/portal/client');
        }

        if (! $onboarding->execute($user)) {
            return to_route('portal.contractor.onboarding');
        }

        $company = $user->companies()->first();
        $stats = $company instanceof Company ? resolve(ReadDashboardStatsAction::class)->execute($company, $user) : [];
        $standing = $this->rank->execute($user, 3);
        // The first visit makes the rank row; firstOrCreate keeps two quick visits from making two.
        $userRank = UserRank::query()->firstOrCreate(['user_id' => $user->id], [
            'rank' => 'INITIATE', 'rank_level' => 1, 'homie_message' => UserRank::RANKS[1]['homie_quote'],
            'total_earnings' => $company instanceof Company ? $this->earned($company) : 0,
            'jobs_completed' => $stats['completedProjects'] ?? 0, 'average_rating' => $stats['averageRating'] ?? 0,
        ]);
        $tier = UserRank::RANKS[$userRank->rank_level] ?? UserRank::RANKS[1];

        return view('web.portal.contractor.dashboard', [
            'stats' => $stats, ...$this->business($company, $user),
            'progress' => ['level' => $standing['level'], 'xp_total' => $standing['xp_total'], 'xp_to_next_level' => 100],
            'activeQuests' => $standing['active_quests'],
            'completedQuestsCount' => $user->quests()->where('status', 'completed')->count(),
            'rank' => ['name' => $userRank->rank, 'level' => $userRank->rank_level, 'homie_quote' => $userRank->homie_message ?? $tier['homie_quote'], 'requirement' => $tier['requirement']],
            'rankSummary' => $standing['rank'],
            'crmData' => $crm->execute($company, $user),
        ]);
    }

    public function clientDashboard(Request $request): mixed
    {
        $user = $this->actor($request);
        if ($user->isAdmin()) {
            return redirect('/dashboard/v2');
        }

        // A pure pro goes to their own home; one with both profiles, in client mode, stays.
        if ($user->is_contractor === true && $user->is_dual_profile !== true) {
            return redirect('/portal/contractor');
        }

        return app()->call([resolve(DashboardController::class), 'index']);
    }

    public function clientAppointments(Request $request): Redirector|RedirectResponse|Factory|View
    {
        $user = $this->actor($request);

        return $user->is_contractor === true && $user->is_dual_profile !== true ? redirect('/portal/contractor') : resolve(AppointmentsController::class)->index($request);
    }

    public function clientAppointmentDetail(Request $request, string $id): Factory|View
    {
        return resolve(AppointmentsController::class)->show($request, $id);
    }

    public function contractorQuests(Request $request): Factory|View
    {
        $user = $this->actor($request);
        $standing = $this->rank->execute($user);
        $quests = [];
        foreach ($user->quests()->with('questDefinition')->get() as $quest) {
            $definition = $quest->questDefinition;
            if ($definition instanceof QuestDefinition) {
                $quests[] = [
                    'id' => $quest->id, 'code' => $definition->code, 'title' => $definition->title, 'description' => $definition->description, 'xp_value' => $definition->xp_value,
                    'difficulty' => $definition->difficulty, 'status' => $quest->status, 'progress' => $quest->progress ?? 0, 'completed_at' => $quest->completed_at,
                ];
            }
        }

        $badges = $user->badges()->with('badge')->get()->map(static fn (UserBadge $earned): array => [
            'id' => $earned->id, 'name' => $earned->badge->name ?? 'Badge', 'description' => $earned->badge->description ?? '', 'icon' => $earned->badge->icon ?? '🏆', 'earned_at' => $earned->earned_at,
        ]);

        return view('web.portal.contractor.quests', [
            'progress' => ['level' => $standing['level'], 'xp_total' => $standing['xp_total'], 'xp_current_level' => $standing['xp_current_level'], 'xp_to_next_level' => 100,
                'primary_specialty' => $user->companies()->first()->primary_specialty ?? 'Contractor'],
            'allQuests' => $quests, 'userBadges' => $badges, 'rankSummary' => $standing['rank'],
            'stats' => ['total_quests' => count($quests), 'completed_quests' => count(array_filter($quests, static fn (array $q): bool => $q['status'] === 'completed')),
                'in_progress_quests' => count(array_filter($quests, static fn (array $q): bool => $q['status'] === 'in_progress')), 'total_badges' => $badges->count()],
        ]);
    }

    public function contractorOnboarding(Request $request, FinishOnboardingWhenReadyAction $onboarding): Factory|View|RedirectResponse
    {
        return $onboarding->execute($this->actor($request)) ? to_route('portal.contractor') : view('web.portal.contractor.homie-onboarding');
    }

    /** @return array{upcomingAppointments: mixed, pastDueAppointments: mixed, recentReviews: mixed, bookingUrl: mixed, weekAhead: mixed} */
    private function business(?Company $company, User $user): array
    {
        if (! $company instanceof Company) {
            return ['upcomingAppointments' => [], 'pastDueAppointments' => [], 'recentReviews' => [], 'bookingUrl' => null, 'weekAhead' => null];
        }

        return [
            'upcomingAppointments' => resolve(ListUpcomingJobsAction::class)->execute($company),
            'pastDueAppointments' => resolve(ListPastDueJobsAction::class)->execute($company),
            'recentReviews' => resolve(ListRecentReviewsAction::class)->execute($company),
            'bookingUrl' => resolve(ReadBookingUrlAction::class)->execute($company, $user),
            'weekAhead' => resolve(ReadWeekAheadAction::class)->execute($company),
        ];
    }

    private function earned(Company $company): float
    {
        $sum = Appointment::query()->where('company_id', $company->id)->where('status', 'completed')->sum('price');

        return is_numeric($sum) ? (float) $sum : 0.0;
    }
}
