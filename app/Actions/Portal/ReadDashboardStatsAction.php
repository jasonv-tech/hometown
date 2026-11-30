<?php

declare(strict_types=1);

namespace App\Actions\Portal;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\OnboardingProgress;
use App\Models\Payment;
use App\Models\Review;
use App\Models\User;
use App\Support\Timezone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

final readonly class ReadDashboardStatsAction
{
    /** @return array<string, int|float|null> */
    public function execute(Company $company, User $owner): array
    {
        $reviews = Review::query()->ofCompany($company->id);
        $average = (clone $reviews)->avg('stars');

        return [
            ...$this->jobCounts($company->id),
            ...$this->money($company->id),
            'monthlyGoal' => $this->monthlyGoal($owner),
            'averageRating' => is_numeric($average) ? round((float) $average, 1) : null,
            'totalReviews' => (clone $reviews)->count(),
        ];
    }

    /** @return array<string, int> today's jobs counted as Homie, the calendar, the daily brief and End of day count them */
    private function jobCounts(int $companyId): array
    {
        return [
            'activeProjects' => $this->jobsOf($companyId)->stillToCome()->count(),
            // Not closed yet: this morning's still to close too.
            'todayJobs' => $this->jobsOf($companyId)->scheduledToday()->count(),
            'todayAll' => $this->jobsOf($companyId)->onToday()->count(),
            // Of those, the ones whose hour has passed and the ones under way: the greeting says each for what it is.
            'todayToClose' => $this->jobsOf($companyId)->toClose()->fromToday()->count(),
            'todayUnderWay' => $this->jobsOf($companyId)->scheduledToday()->whereIn('status', Appointment::UNDER_WAY)->count(),
            'pastDue' => $this->jobsOf($companyId)->toClose()->count(),
            'completedProjects' => $this->jobsOf($companyId)->where('status', 'completed')->count(),
        ];
    }

    /** @return array<string, int|null> earned this month, collected, and still owed on the invoices sent */
    private function money(int $companyId): array
    {
        [$monthStart, $monthEnd] = $this->businessMonth();
        // A job finished with only an estimate has no price yet: it counts once the pro adds it.
        $priced = $this->jobsOf($companyId)->where('status', 'completed')->whereBetween('scheduled_at', [$monthStart, $monthEnd])->where('price', '>', 0);
        $pricedJobs = (clone $priced)->count();
        $sum = (clone $priced)->sum('price');
        $earnedCents = (int) round((is_numeric($sum) ? (float) $sum : 0.0) * 100);
        $completed = $this->jobsOf($companyId)->where('status', 'completed')->whereBetween('scheduled_at', [$monthStart, $monthEnd])->count();
        $open = Invoice::query()->where('company_id', $companyId)->where('status', Invoice::STATUS_ISSUED);

        return [
            'totalEarnings' => $earnedCents,
            'avgJobValue' => $pricedJobs > 0 ? intdiv($earnedCents, $pricedJobs) : null,
            'unpricedJobs' => $completed - $pricedJobs,
            'collectedMtd' => Payment::collectedCents($companyId, $monthStart, $monthEnd),
            // After any deposit, which collectedMtd already counts: the Invoices page's "Outstanding", and its overdue part.
            'outstandingTotal' => Invoice::owedCents(clone $open),
            'overdueTotal' => Invoice::owedCents((clone $open)->where('due_at', '<', now())),
        ];
    }

    /** The goal the pro set while signing up as a contractor, or in their first sign-up when there is no contractor one. */
    private function monthlyGoal(User $owner): ?float
    {
        $progress = OnboardingProgress::query()->where('user_id', $owner->id)->get(['profile_type', 'monthly_income_goal']);
        $chosen = $progress->firstWhere('profile_type', 'contractor') ?? $progress->first();
        $goal = $chosen instanceof OnboardingProgress ? $chosen->monthly_income_goal : null;

        return is_numeric($goal) && (float) $goal > 0 ? (float) $goal : null;
    }

    /** @return Builder<Appointment> */
    private function jobsOf(int $companyId): Builder
    {
        return Appointment::query()->where('company_id', $companyId);
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function businessMonth(): array
    {
        $now = now(Timezone::BUSINESS);

        return [$now->copy()->startOfMonth()->utc(), $now->copy()->endOfMonth()->utc()];
    }
}
