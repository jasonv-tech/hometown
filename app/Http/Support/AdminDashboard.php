<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Actions\Contractors\CountApprovalQueueAction;
use App\Models\AiUsageEvent;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Listing;
use App\Models\Payment;
use App\Models\SupportTicket;
use App\Models\User;
use App\Support\Timezone;
use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The numbers on the admin panel's home. Days, weeks and months are the business's; the queries compare in UTC. The
 * business's jobs leave out a booking by or with one of the team's test accounts, as the appointments list does until
 * "Show test appointments" is on.
 */
final readonly class AdminDashboard
{
    private Carbon $now;

    private Carbon $startOfDay;

    private Carbon $startOfMonth;

    private Carbon $startOfWeek;

    private Carbon $endOfWeek;

    /** @var array{ready: int, missing: int} */
    private array $approvals;

    public function __construct(private Carbon $local)
    {
        $this->now = now();
        $this->startOfDay = $this->utc($local->copy()->startOfDay());
        $this->startOfMonth = $this->utc($local->copy()->startOfMonth());
        $this->startOfWeek = $this->utc($local->copy()->startOfWeek());
        $this->endOfWeek = $this->utc($local->copy()->endOfWeek());
        // The approval queue's own rule, so the numbers here are the numbers there.
        $this->approvals = resolve(CountApprovalQueueAction::class)->execute();
    }

    /** @return array<string, int> */
    public function today(): array
    {
        return [
            'appointments_today' => $this->onTheDays($this->startOfDay, $this->utc($this->local->copy()->endOfDay())),
            // Booked, its hour gone and never closed, as the pros read "To close": they are reminded, and each is
            // cancelled two weeks on.
            'jobs_past_due' => $this->jobs()->toClose()->count(),
            'pending_contractors' => $this->pendingContractors(),
            'pending_contractors_ready' => $this->approvals['ready'],
            // Pros paying through the App Store or Google Play, as the store webhook last reported.
            'paying_workforce' => User::query()->where('app_tier2_active', true)->count(),
            'paying_pro' => User::query()->where('app_tier1_active', true)->where('app_tier2_active', false)->count(),
            'open_tickets' => SupportTicket::query()->whereIn('status', ['open', 'in_progress'])->count(),
            // Every pro account, whatever its approval, robots and test accounts left out: the Pros card's own count.
            'total_pros' => User::query()->counted()->where('is_contractor', true)->count(),
            'total_listings' => Listing::count(),
        ];
    }

    /** @return array<string, int|array<string, int>> */
    public function money(): array
    {
        $done = fn (): Builder => $this->jobs()->where('status', 'completed')->whereBetween('scheduled_at', [$this->startOfMonth, $this->now]);
        // The same days of last month, so the 5th is not measured against a whole month.
        $lastMonth = [$this->utc($this->local->copy()->subMonthNoOverflow()->startOfMonth()), $this->utc($this->local->copy()->subMonthNoOverflow())];

        return [
            'revenue_mtd' => (int) (Typed::float($done()->sum('price')) * 100),
            'revenue_last_month_so_far' => (int) (Typed::float($this->jobs()->where('status', 'completed')->whereBetween('scheduled_at', $lastMonth)->sum('price')) * 100),
            'completed_this_month' => $done()->count(),
            // Finished with only an estimate: they count in the money once the pro gives the price.
            'completed_unpriced_this_month' => $done()->where(fn (QueryBuilder $q): QueryBuilder => $q->whereNull('price')->orWhere('price', '<=', 0))->count(),
            // This month's bookings, and where they ended up.
            'jobs_this_month' => [
                'booked' => $this->jobs()->whereBetween('created_at', [$this->startOfMonth, $this->now])->count(),
                'done' => $done()->count(),
                'cancelled' => $this->jobs()->whereIn('status', ['cancelled', 'declined'])->whereBetween('updated_at', [$this->startOfMonth, $this->now])->count(),
            ],
            // What customers paid the pros this month, counted as each pro's Payments page counts it.
            'paid_to_pros_month_cents' => Payment::collectedCents(null, $this->startOfMonth, $this->now),
            // Whole cents, from millionths of a dollar, rounded as AI Health rounds them.
            'ai_cost_today_cents' => (int) round(Typed::int(AiUsageEvent::query()->where('occurred_at', '>=', $this->startOfDay)->sum('cost_micro_usd')) / 10_000),
            'ai_cost_month_cents' => (int) round(Typed::int(AiUsageEvent::query()->where('occurred_at', '>=', $this->startOfMonth)->sum('cost_micro_usd')) / 10_000),
        ];
    }

    /** @return array<string, int> */
    public function growth(): array
    {
        $week = [$this->startOfWeek, $this->endOfWeek];

        return [
            'appointments_this_week' => $this->onTheDays(...$week),
            'appointments_last_week' => $this->onTheDays($this->utc($this->local->copy()->subWeek()->startOfWeek()), $this->utc($this->local->copy()->subWeek()->endOfWeek())),
            'new_contractors_this_week' => User::query()->counted()->where('is_contractor', true)->whereBetween('created_at', $week)->count(),
            // Homeowners who made an account, not the pros' own contact lists (which count texts and invites).
            'new_customers_this_week' => User::query()->counted()->where(static fn (QueryBuilder $q): QueryBuilder => $q->where('is_contractor', false)->orWhereNull('is_contractor'))
                ->whereNotIn('id', User::backOffice()->select('id'))
                ->whereBetween('created_at', $week)
                ->count(),
            'added_to_pro_lists_this_week' => Customer::query()->whereBetween('created_at', $week)->count(),
            'support_resolved_this_week' => SupportTicket::query()->where('status', 'resolved')->whereBetween('closed_at', $week)->count(),
        ];
    }

    /** @return array<string, mixed> */
    public function charts(): array
    {
        return [
            'top_services' => $this->topServices(),
            'revenue_by_day' => $this->revenueByDay(),
            'status_breakdown' => $this->statusBreakdown(),
            'contractors_by_status' => [
                'approved' => User::query()->counted()->where('is_contractor', true)->where('contractor_status', 'approved')->count(),
                // The approval queue's count, as the card at the top: a sign-up that never set anything up is not waiting.
                'pending' => $this->pendingContractors(),
                'banned' => User::query()->counted()->where('is_contractor', true)->where('contractor_status', 'rejected')->count(),
            ],
        ];
    }

    /** @return Collection<int, array{id: int<0, max>, customer: string, service: string|null, contractor: string|null, status: string, scheduled_at: string|null, updated_at: string|null}> */
    public function recentJobs(): Collection
    {
        return $this->jobs()->withWhoItIsFor()
            ->with('company:id,name,owner_id')
            ->latest('updated_at')
            ->limit(8)
            ->get()
            ->map(static fn (Appointment $a): array => [
                'id' => $a->id,
                // A job booked by text is filed under the pro: its customer is the CRM record, as the pro's Jobs and
                // the appointments list say it.
                'customer' => $a->customerLabel() ?? 'No customer on file',
                'service' => $a->display_service_title,
                'contractor' => $a->company?->name,
                'status' => $a->status,
                'scheduled_at' => $a->scheduled_at?->toIso8601String(),
                'updated_at' => $a->updated_at?->toIso8601String(),
            ]);
    }

    /** @return Collection<int, array{id: int<0, max>, subject: string, user: non-empty-string, status: 'cancelled'|'closed'|'in_progress'|'open'|'resolved', priority: 'high'|'low'|'medium', created_at: string|null}> */
    public function recentTickets(): Collection
    {
        return SupportTicket::with('user:id,first_name,last_name')
            ->latest('created_at')
            ->limit(5)
            ->get()
            ->map(static function (SupportTicket $t): array {
                $name = trim(Typed::string($t->user?->first_name).' '.Typed::string($t->user?->last_name));

                return [
                    'id' => $t->id,
                    'subject' => $t->subject,
                    'user' => $name !== '' ? $name : 'Unknown',
                    'status' => $t->status,
                    'priority' => $t->priority,
                    'created_at' => $t->created_at?->toIso8601String(),
                ];
            });
    }

    /** @return Collection<int, array{id: int<0, max>, name: non-empty-string, status: 'approved'|'pending'|'rejected', created_at: string|null}> */
    public function recentContractors(): Collection
    {
        return User::query()->counted()->where('is_contractor', true)
            ->latest('created_at')
            ->limit(5)
            ->get(['id', 'first_name', 'last_name', 'contractor_status', 'created_at'])
            ->map(static function (User $u): array {
                $name = trim($u->first_name.' '.$u->last_name);

                return [
                    'id' => $u->id,
                    'name' => $name !== '' ? $name : 'Contractor',
                    'status' => $u->contractor_status,
                    'created_at' => $u->created_at?->toIso8601String(),
                ];
            });
    }

    private function utc(Carbon $at): Carbon
    {
        return $at->copy()->utc();
    }

    /** @return Builder<Appointment> */
    private function jobs(): Builder
    {
        return Appointment::query()->excludeQa();
    }

    /** Jobs on the days, done or still to do; the ones called off are not jobs. */
    private function onTheDays(Carbon $from, Carbon $to): int
    {
        return $this->jobs()->whereBetween('scheduled_at', [$from, $to])->whereNotIn('status', ['cancelled', 'declined'])->count();
    }

    private function pendingContractors(): int
    {
        return $this->approvals['ready'] + $this->approvals['missing'];
    }

    /** @return Collection<int, array{name: string, count: int, revenue_cents: int, unpriced: int}> */
    private function topServices(): Collection
    {
        // The five services done most this month, by what was booked (Homie's jobs have no listing).
        $serviceName = "COALESCE(NULLIF(appointments.service_title, ''), listings.title, 'Untitled service')";

        return $this->jobs()
            ->where('appointments.status', 'completed')
            ->whereBetween('appointments.scheduled_at', [$this->startOfMonth, $this->now])
            ->leftJoin('listings', 'listings.id', '=', 'appointments.listing_id')
            ->toBase()
            // By the alias: MariaDB does not match a repeated expression to the select.
            ->groupBy('name')
            ->orderByDesc(DB::raw('COUNT(appointments.id)'))
            ->orderByDesc('revenue_sum')
            ->limit(5)
            ->get([
                DB::raw("{$serviceName} as name"),
                DB::raw('COUNT(appointments.id) as count'),
                DB::raw('COALESCE(SUM(appointments.price), 0) as revenue_sum'),
                // Finished with only an estimate: a job done with no price yet, not a free one.
                DB::raw('SUM(CASE WHEN appointments.price IS NULL OR appointments.price <= 0 THEN 1 ELSE 0 END) as unpriced'),
            ])
            ->map(static fn (object $row): array => [
                'name' => Typed::string(data_get($row, 'name')),
                'count' => Typed::int(data_get($row, 'count')),
                'revenue_cents' => (int) round(Typed::float(data_get($row, 'revenue_sum')) * 100),
                'unpriced' => Typed::int(data_get($row, 'unpriced')),
            ])
            ->values();
    }

    /**
     * The value of the jobs done each day of the last 90, by the business's calendar.
     *
     * @return list<array{date: string, revenue_cents: int, completed_count: int}>
     */
    private function revenueByDay(): array
    {
        $firstDay = $this->local->copy()->subDays(89)->startOfDay();
        $doneByDay = $this->jobs()
            ->where('status', 'completed')
            ->whereBetween('scheduled_at', [$this->utc($firstDay), $this->now])
            ->get(['scheduled_at', 'price'])
            ->groupBy(static fn (Appointment $a): string => Typed::string($a->scheduled_at?->copy()->setTimezone(Timezone::BUSINESS)->toDateString()));

        $days = [];
        for ($d = $firstDay->copy(); $d->lte($this->local); $d->addDay()) {
            $bucket = $doneByDay[$d->toDateString()] ?? collect();
            $days[] = [
                'date' => $d->toDateString(),
                'revenue_cents' => (int) round(Typed::float($bucket->sum('price')) * 100),
                'completed_count' => $bucket->count(),
            ];
        }

        return $days;
    }

    /**
     * Where the bookings of the last 30 days stand now.
     *
     * @return array<string, int>
     */
    private function statusBreakdown(): array
    {
        $statusCounts = $this->jobs()
            ->whereBetween('created_at', [$this->utc($this->local->copy()->subDays(29)->startOfDay()), $this->now])
            ->toBase()
            ->select('status', DB::raw('COUNT(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status');
        $count = static fn (string ...$statuses): int => array_sum(array_map(static fn (string $status): int => Typed::int($statusCounts[$status] ?? 0), $statuses));

        return [
            'pending' => $count('pending'),
            'scheduled' => $count('scheduled', 'rescheduled'),
            'on_route' => $count('on_route', 'arrived'),
            'in_progress' => $count('in_progress'),
            'completed' => $count('completed'),
            'cancelled' => $count('cancelled', 'declined'),
        ];
    }
}
