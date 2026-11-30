<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Actions\Gamification\ReadRankAction;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\Review;
use App\Notifications\AppointmentNotifier;
use App\Support\Timezone;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

/** A pro's day: the morning brief (today, what to close, what is next) and the evening summary (done, earned, tomorrow). */
final class ContractorDayController extends Controller
{
    public function __construct(private readonly AppointmentNotifier $notifier) {}

    public function dailyBriefing(Request $request, ReadRankAction $rank): Factory|View
    {
        $user = $this->actor($request);
        $company = $user->companies()->first();
        $standing = $rank->execute($user);
        $day = $company instanceof Company ? $this->brief($company) : ['stats' => ['scheduled' => 0, 'in_progress' => 0, 'completed_today' => 0, 'avg_rating' => null], 'upcomingAppointments' => [], 'toClose' => [], 'toCloseCount' => 0];

        return view('web.portal.contractor.daily-briefing', [...$day,
            'progress' => ['level' => $standing['level'], 'xp_total' => $standing['xp_total'], 'xp_current_level' => $standing['xp_current_level'], 'xp_to_next_level' => 100],
            'activeQuests' => $standing['active_quests'], 'rankSummary' => $standing['rank']]);
    }

    public function endOfDaySummary(Request $request): Factory|View
    {
        $company = $this->actor($request)->companies()->first();
        // The day where the jobs happen, not the server's UTC day.
        $now = CarbonImmutable::now(Timezone::BUSINESS);
        $closed = $company instanceof Company ? $this->doneToday($company, $now)->withWhoItIsFor()->get() : new Collection;
        // Tomorrow's jobs are the booked ones ahead, the same rule the calendar uses.
        $tomorrow = $company instanceof Company ? Appointment::query()->where('company_id', $company->id)->ahead()
            ->whereBetween('scheduled_at', [$now->addDay()->startOfDay()->utc(), $now->addDay()->endOfDay()->utc()])->withWhoItIsFor()->orderBy('scheduled_at')->get() : new Collection;
        $price = static fn (Appointment $job): float => (float) ($job->price ?? 0);

        return view('web.portal.contractor.end-of-day', [
            // Jobs marked done today, whatever day they were for; one with no price yet is work done, not $0 earned.
            'summary' => ['date' => $now->format('l, F j'), 'closed' => $closed->count(), 'earned' => array_sum($closed->map($price)->all()),
                'unpriced' => $closed->filter(static fn (Appointment $job): bool => $price($job) <= 0)->count(), 'tomorrow' => $tomorrow->count()],
            'closedJobs' => $closed->map(static fn (Appointment $job): array => ['id' => $job->id, 'title' => $job->display_service_title ?? 'Job', 'client' => $job->customerLabel(), 'price' => $price($job) > 0 ? $price($job) : null])->values(),
            'tomorrowJobs' => $tomorrow->map(static fn (Appointment $job): array => [
                'id' => $job->id, 'time' => $job->scheduled_at?->copy()->setTimezone(Timezone::BUSINESS)->format('g:i A'), 'title' => $job->display_service_title ?? 'Job', 'client' => $job->customerLabel(),
            ])->values(),
        ]);
    }

    /** @return array<string, mixed> the four numbers, the next ten jobs, and the jobs whose hour passed still open */
    private function brief(Company $company): array
    {
        $now = CarbonImmutable::now(Timezone::BUSINESS);
        $jobs = static fn (): \Illuminate\Contracts\Database\Query\Builder => Appointment::query()->where('company_id', $company->id);
        $rating = Review::query()->ofCompany($company->id)->avg('stars');
        $upcoming = $jobs()->stillToCome()->whereNotNull('scheduled_at')->withWhoItIsFor()->orderBy('scheduled_at')->limit(10)->get();
        $upcomingReach = $this->notifier->reach($upcoming);
        $pastDue = $jobs()->toClose();
        $toClose = (clone $pastDue)->withWhoItIsFor()->todaysFirst()->limit(10)->get();
        $reach = $this->notifier->reach($toClose);

        return [
            // The whole day, done ones too, as the calendar and the panel count it.
            'stats' => ['scheduled' => $jobs()->onToday()->count(), 'in_progress' => $jobs()->whereIn('status', Appointment::UNDER_WAY)->count(),
                'completed_today' => $this->doneToday($company, $now)->count(), 'avg_rating' => is_numeric($rating) ? round((float) $rating, 1) : null],
            'upcomingAppointments' => $upcoming->map(static fn (Appointment $job): array => [
                'id' => $job->id, 'scheduled_at' => $job->scheduled_at?->toIso8601String(), 'status' => $job->status, 'earlier_today' => $job->isEarlierToday(),
                'title' => self::title($job), 'customer' => $job->customerLabel(), 'texts_off' => $upcomingReach[$job->id]['texts_off'] ?? false,
            ]),
            // Closing one with only an estimate asks what the pro charged.
            'toClose' => $toClose->map(static fn (Appointment $job): array => [
                'id' => $job->id, 'scheduled_at' => $job->scheduled_at?->toIso8601String(), 'status' => $job->status, 'past_due' => true, 'earlier_today' => $job->isEarlierToday(),
                'title' => self::title($job), 'customer' => ['name' => $job->customerLabel() ?? '', ...($reach[$job->id] ?? [])],
                'price' => $job->price !== null ? (float) $job->price : null, 'price_min' => $job->price_min !== null ? (float) $job->price_min : null, 'price_max' => $job->price_max !== null ? (float) $job->price_max : null,
            ]),
            'toCloseCount' => $pastDue->count(),
        ];
    }

    /** @return Builder<Appointment> marked done today by the history of its status: a later edit moves updated_at */
    private function doneToday(Company $company, CarbonImmutable $now): Builder
    {
        $today = [$now->startOfDay()->utc(), $now->endOfDay()->utc()];

        return Appointment::query()->where('company_id', $company->id)->where('status', 'completed')
            ->whereHas('histories', static fn (Builder $history): \Illuminate\Contracts\Database\Query\Builder => $history->where('status', 'completed')->whereBetween('created_at', $today));
    }

    private static function title(Appointment $job): string
    {
        $title = $job->display_service_title;

        return $title !== null && $title !== '' ? $title : 'Job';
    }
}
