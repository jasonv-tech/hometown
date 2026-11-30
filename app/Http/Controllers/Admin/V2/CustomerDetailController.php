<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Http\Controllers\Controller;
use App\Http\Resources\Crm\ActivityEntryResource;
use App\Http\Resources\Crm\CustomerResource;
use App\Http\Resources\Crm\DealResource;
use App\Http\Resources\Crm\TaskResource;
use App\Models\ActivityEntry;
use App\Models\Appointment;
use App\Models\CrmNote;
use App\Models\CrmTask;
use App\Models\Customer;
use App\Models\Deal;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Contracts\Database\Eloquent\Builder as EloquentBuilderContract;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Collection;
use Inertia\Inertia;
use Inertia\Response;

final class CustomerDetailController extends Controller
{
    public function show(User $user): Response
    {
        // Aggregate customer records across ALL companies for this user.
        $customers = Customer::query()->where('user_id', $user->id)
            ->withCount('deals')
            ->with(['company:id,name', 'tags', 'deals' => static function (EloquentBuilderContract $q): void {
                $q->with(['customer:id,first_name,last_name', 'company:id,name', 'owner:id,first_name,last_name'])
                    ->orderByDesc('updated_at');
            }])
            ->get();
        $ids = array_values($customers->map(static fn (Customer $c): int => $c->id)->all());

        $customerIds = $customers->pluck('id')->toArray();

        [$workDone, $unpriced, $avgHealthScore, $avgChurnRisk, $totalDeals, $totalAppointments] = $this->totalsOf($user, $customers, $ids);

        [$deals, $appointments, $tasks, $notes, $timeline] = $this->recordOf($customerIds, $user);

        [$allTags, $companies] = $this->tagsAndCompanies($customers);

        return Inertia::render('customers/detail', [
            'user' => [
                'id' => $user->id,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'email' => $user->email,
                'phone' => $user->phone,
                'is_active' => $user->is_active,
                'created_at' => $user->created_at?->toIso8601String(),
            ],
            'aggregate' => [
                'work_done_cents' => $workDone,
                'unpriced_jobs' => $unpriced,
                'avg_health_score' => $avgHealthScore !== null ? round($avgHealthScore) : null,
                'avg_churn_risk' => $avgChurnRisk !== null ? round((float) $avgChurnRisk, 3) : null,
                'total_deals' => $totalDeals,
                'total_appointments' => $totalAppointments,
                'lifecycle_stages' => $customers->map(static fn (Customer $c): string => $c->lifecycle_stage->value)->filter()->unique()->values(),
            ],
            'customers' => CustomerResource::collection($customers),
            'companies' => $companies,
            'deals' => DealResource::collection($deals),
            'appointments' => $appointments,
            'tasks' => TaskResource::collection($tasks),
            'notes' => $notes,
            'tags' => $allTags,
            'timeline' => ActivityEntryResource::collection($timeline),
        ]);
    }

    /**
     * The tags across the person's customer records, and the businesses those records belong to.
     *
     * @param  Collection<int, Customer>  $customers
     * @return array{Collection<int, Tag>, \Illuminate\Support\Collection<int, array{id: int<0, max>, name: string|null, lifecycle_stage: 'active'|'churned'|'customer'|'dormant'|'lead', lifecycle_stage_label: string}>}
     */
    private function tagsAndCompanies(Collection $customers): array
    {
        // Tags aggregated
        $allTags = $customers->flatMap(fn (Customer $c): Collection => $c->tags)->unique('id')->values();

        // Companies involved
        $companies = $customers->map(fn (Customer $c): array => [
            'id' => $c->company?->id,
            'name' => $c->company?->name,
            'lifecycle_stage' => $c->lifecycle_stage?->value,
            'lifecycle_stage_label' => $c->lifecycle_stage?->label(),
        ])->filter(fn (mixed $c): bool => $c['id'] !== null)->unique('id')->values();

        return [$allTags, $companies];
    }

    /**
     * The customer's work done, unpriced jobs, health, churn risk and counts.
     *
     * @param  Collection<int, Customer>  $customers
     * @param  list<int<0, max>>  $ids
     * @return array{int, int, float|int|null, float|int|null, mixed, int<0, max>}
     */
    private function totalsOf(User $user, Collection $customers, array $ids): array
    {
        // Aggregate stats across all customer records. Work done: the finished jobs' prices, booked
        // from the account or filed under a pro's record of them, as each pro's own list counts it.
        $fromTheAccount = Appointment::where('user_id', $user->id)->where('status', 'completed')
            ->whereNotIn('company_id', $customers->pluck('company_id'));
        $workDone = array_sum(Customer::workDoneCents($ids))
            + (int) round((float) (clone $fromTheAccount)->where('price', '>', 0)->sum('price') * 100);
        // The finished jobs that figure leaves out until their pro gives what was charged.
        $unpriced = array_sum(Customer::unpricedJobs($ids))
            + (clone $fromTheAccount)->where(fn (QueryBuilder $none): QueryBuilder => $none->whereNull('price')->orWhere('price', '<=', 0))->count();
        $avgHealthScore = $customers->avg('health_score');
        $avgChurnRisk = $customers->avg('churn_risk');
        $totalDeals = $customers->sum('deals_count');
        // Every booking of this person, as the list below shows them; a job booked by Homie has no CRM record behind it.
        $totalAppointments = Appointment::where('user_id', $user->id)->count();

        return [$workDone, $unpriced, $avgHealthScore, $avgChurnRisk, $totalDeals, $totalAppointments];
    }

    /**
     * The customer's deals, jobs, tasks, notes and timeline.
     *
     * @param  array<mixed>  $customerIds
     * @return array{Collection<int, Deal>, \Illuminate\Support\Collection<int, array{id: int<0, max>, scheduled_at: string|null, status: string, service: non-empty-string, contractor: string, price: float|null, price_min: numeric-string|null, price_max: numeric-string|null}>, Collection<int, CrmTask>, Collection<int, CrmNote>, Collection<int, ActivityEntry>}
     */
    private function recordOf(array $customerIds, User $user): array
    {
        // All deals (across companies)
        $deals = Deal::whereIn('customer_id', $customerIds)
            ->with(['customer:id,first_name,last_name', 'company:id,name', 'owner:id,first_name,last_name'])
            ->latest('updated_at')
            ->limit(50)
            ->get();

        $appointments = $this->appointmentsOf($user);

        // Tasks across all customer records
        $tasks = CrmTask::where(function (EloquentBuilderContract $q) use ($customerIds): void {
            $q->where(function (QueryBuilder $sub) use ($customerIds): void {
                $sub->where('subject_type', 'customer')
                    ->whereIn('subject_id', $customerIds);
            });
        })
            ->with(['assignee:id,first_name,last_name', 'company:id,name'])
            ->latest('due_at')
            ->limit(20)
            ->get();

        // Notes across customer records
        $notes = CrmNote::where('subject_type', 'customer')
            ->whereIn('subject_id', $customerIds)
            ->latest()
            ->limit(20)
            ->get(['id', 'body', 'author_user_id', 'created_at']);

        // Activity timeline across all customer records
        $timeline = ActivityEntry::where('subject_type', 'customer')
            ->whereIn('subject_id', $customerIds)
            ->with('actor:id,first_name,last_name')
            ->latest('occurred_at')
            ->limit(50)
            ->get();

        return [$deals, $appointments, $tasks, $notes, $timeline];
    }

    /**
     * The person's jobs, newest first, with what each is worth.
     *
     * @return \Illuminate\Support\Collection<int, array{id: int<0, max>, scheduled_at: string|null, status: string, service: non-empty-string, contractor: string, price: float|null, price_min: numeric-string|null, price_max: numeric-string|null}>
     */
    private function appointmentsOf(User $user): \Illuminate\Support\Collection
    {
        // Their appointments: the ones still on, soonest first, then the rest, newest first. By date
        // alone, the next live one sat under four cancelled ones set further ahead.
        $live = fn (Appointment $a): bool => in_array($a->status, [...Appointment::BOOKED, ...Appointment::UNDER_WAY], true) && ! $a->isToClose();

        return Appointment::where('user_id', $user->id)
            ->with(['listing:id,title', 'company:id,name'])
            ->latest('scheduled_at')
            ->limit(50)
            ->get()
            ->sortBy(fn (Appointment $a): array => [$live($a) ? 0 : 1, $live($a) ? ($a->scheduled_at?->getTimestamp() ?? PHP_INT_MAX) : -($a->scheduled_at?->getTimestamp() ?? 0)])
            ->take(20)
            ->values()
            ->map(fn (Appointment $a): array => [
                'id' => $a->id,
                'scheduled_at' => $a->scheduled_at?->toIso8601String(),
                'status' => $a->status,
                'service' => $a->display_service_title !== null && $a->display_service_title !== '' ? $a->display_service_title : 'Appointment',
                'contractor' => $a->company->name ?? 'Hometown',
                'price' => $a->price,
                // The range the customer was quoted, as the appointments list shows it.
                'price_min' => $a->price_min,
                'price_max' => $a->price_max,
            ]);
    }
}
