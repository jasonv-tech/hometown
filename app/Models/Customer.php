<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CustomerLifecycleStage;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToUser;
use App\Models\Concerns\HasActivities;
use App\Models\Concerns\HasAddresses;
use App\Models\Concerns\HasAFullName;
use App\Models\Concerns\HasAppointments;
use App\Models\Concerns\HasDeals;
use App\Models\Concerns\HasLeads;
use App\Models\Concerns\HasNotes;
use App\Models\Concerns\HasPayments;
use App\Models\Concerns\HasQuotes;
use App\Models\Concerns\HasTags;
use App\Models\Concerns\HasTasks;
use App\Models\Concerns\InteractsWithMeta;
use App\Models\Concerns\StoresItsEmailLowercase;
use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Override;

class Customer extends AbstractModel
{
    use BelongsToCompany;
    use BelongsToUser;
    use HasActivities;
    use HasAddresses;
    use HasAFullName;
    use HasAppointments;
    use HasDeals;
    use HasLeads;
    use HasNotes;
    use HasPayments;
    use HasQuotes;
    use HasTags;
    use HasTasks;
    use InteractsWithMeta;
    use SoftDeletes;
    use StoresItsEmailLowercase;

    protected $fillable = [
        'company_id', 'user_id',
        'first_name', 'last_name', 'email', 'phone_e164',
        'primary_address_id', 'lifecycle_stage',
        'source', 'source_ref',
        'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content',
        'health_score', 'churn_risk', 'lifetime_value_cents',
        'first_hired_at', 'last_contact_at', 'last_job_at',
        'tags_text', 'notes_summary',
        'sms_opt_in', 'email_opt_in',
    ];

    /** @return BelongsTo<Address, $this> */
    public function primaryAddress(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'primary_address_id');
    }

    /**
     * Who a page starts from when a link names the customer by id: the pro's own
     * record, and nothing personal in the link, where every log would keep it.
     *
     * @return array{id: int, name: string, email: ?string, phone: ?string}|null
     */
    public static function prefillFor(?int $companyId, mixed $id): ?array
    {
        $customer = (($companyId ?? 0) !== 0) && Typed::int($id) > 0 ? self::where('company_id', $companyId)->find(Typed::int($id)) : null;

        return $customer !== null ? ['id' => $customer->id, 'name' => $customer->full_name, 'email' => $customer->email, 'phone' => $customer->phone_e164] : null;
    }

    /**
     * What each customer's finished jobs with their pro came to: the price of every job done, filed under the record (a
     * job booked by text or by the pro) or booked from the customer's account. Nothing kept this in
     * lifetime_value_cents, which stayed $0.
     *
     * @param  list<int>  $ids
     * @return array<int, int> cents by customer id; none for a customer with no work done
     */
    public static function workDoneCents(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $cents = [];
        foreach (self::finishedJobs($ids)->where('a.price', '>', 0)->selectRaw('c.id, SUM(a.price) as total')->pluck('total', 'id') as $id => $total) {
            $cents[Typed::int($id)] = (int) round(Typed::float($total) * 100);
        }

        return $cents;
    }

    /**
     * How many of each customer's finished jobs have no price yet, credited as
     * workDoneCents credits them: beside a work done of $0 or $1,390, the page
     * says the figure leaves them out.
     *
     * @param  list<int>  $ids
     * @return array<int, int> jobs by customer id; none for a customer without one
     */
    public static function unpricedJobs(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $jobs = [];
        $rows = self::finishedJobs($ids)
            ->where(static fn (QueryBuilder $none): QueryBuilder => $none->whereNull('a.price')->orWhere('a.price', '<=', 0))
            ->selectRaw('c.id, COUNT(*) as jobs')
            ->pluck('jobs', 'id');
        foreach ($rows as $id => $count) {
            $jobs[Typed::int($id)] = Typed::int($count);
        }

        return $jobs;
    }

    /**
     * The people with an account the business has worked for, or has a job with, and no record in its book: whoever
     * booked it with Homie, in one tap from the feed or through the team on a call, and whoever the pro scheduled from
     * the app under their own account. More in docs/internal/audit/Customer.md.
     *
     * @return list<array{user_id: int, name: string, email: ?string, phone: ?string, jobs: int, job_id: int, next_job_at: ?string, last_job_at: ?string, work_done_cents: int, unpriced: int, ahead: bool}>
     */
    public static function withAnAccount(Company $company): array
    {
        $theirs = Appointment::query()
            ->where('company_id', $company->id)
            ->whereNull('customer_id')
            ->whereNotNull('user_id')
            ->where('user_id', '!=', (int) $company->owner_id)
            ->whereNotIn('user_id', self::standIns())
            ->whereNotIn('user_id', self::where('company_id', $company->id)->whereNotNull('user_id')->select('user_id'));

        $rows = (clone $theirs)
            ->groupBy('user_id')
            ->selectRaw('user_id, COUNT(*) as jobs, MAX(id) as latest_id, MAX(scheduled_at) as latest_at')
            // The last visit that has come: a job still ahead is "next", not "last".
            ->selectRaw('MAX(CASE WHEN scheduled_at <= ? THEN scheduled_at END) as last_job_at', [now()])
            ->selectRaw("SUM(CASE WHEN status = 'completed' AND price > 0 THEN price ELSE 0 END) as work_done")
            // Finished with no price yet: the row says so rather than $0.
            ->selectRaw("SUM(CASE WHEN status = 'completed' AND (price IS NULL OR price <= 0) THEN 1 ELSE 0 END) as unpriced")
            ->toBase()
            ->latest('latest_at')
            ->get();
        $next = (clone $theirs)->stillToCome()->orderBy('scheduled_at')->get(['id', 'user_id', 'scheduled_at'])->groupBy('user_id')->map->first();
        $people = User::query()->whereIn('id', $rows->pluck('user_id'))->get(['id', 'first_name', 'last_name', 'email', 'phone'])->keyBy('id');

        $customers = [];
        foreach ($rows as $row) {
            $person = $people->get(Typed::int(data_get($row, 'user_id')));
            if ($person instanceof User) {
                $customers[] = self::accountRow($row, $person, $next->get($person->id));
            }
        }

        return $customers;
    }

    /**
     * The work done that no customer on the page is credited with: jobs with no customer on file, under the stand-in,
     * the pro's own account or an account since deleted (unless the book still has its record), and jobs whose record
     * is not in this book (passed on before their customer went with them. More in docs/internal/audit/Customer.md.
     *
     * @return array{cents: int, jobs: int}
     */
    public static function workNotOnFile(Company $company): array
    {
        $row = Appointment::query()
            ->where('company_id', $company->id)
            ->where('status', 'completed')
            ->where('price', '>', 0)
            ->where(fn (QueryBuilder $job): QueryBuilder => $job
                ->where(fn (QueryBuilder $none): QueryBuilder => $none->whereNull('customer_id')->where(fn (QueryBuilder $who): QueryBuilder => $who->whereNull('user_id')
                    ->orWhere('user_id', (int) $company->owner_id)
                    ->orWhereIn('user_id', self::standIns())
                    // A deleted account, unless the book still has its record: that record is credited with it.
                    ->orWhere(fn (QueryBuilder $gone): Builder|\Illuminate\Database\Query\Builder => $gone->whereNotIn('user_id', User::query()->select('id'))
                        ->whereNotIn('user_id', self::where('company_id', $company->id)->whereNotNull('user_id')->select('user_id')))))
                ->orWhereNotIn('customer_id', self::where('company_id', $company->id)->select('id')))
            ->toBase()
            ->selectRaw('COUNT(*) as jobs, COALESCE(SUM(price), 0) as work_done')
            ->first();

        return ['cents' => (int) round(Typed::float(data_get($row, 'work_done')) * 100), 'jobs' => Typed::int(data_get($row, 'jobs'))];
    }

    /**
     * A business's customers, a page at a time: by stage, by a name, email or phone typed with or without its dashes.
     *
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, self>
     */
    public static function pageFor(int $companyId, array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        $query = self::query()->where('company_id', $companyId);
        if (is_string($filters['lifecycle_stage'] ?? null)) {
            $query->where('lifecycle_stage', $filters['lifecycle_stage']);
        }

        $search = $filters['search'] ?? null;
        if (is_string($search) && $search !== '') {
            $query->where(static function (Builder $match) use ($search): void {
                $match->where('first_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%");
                // Many customers are only a phone number; typed with or without its dashes.
                $digits = (string) preg_replace('/\D/', '', $search);
                if (strlen($digits) >= 3) {
                    $match->orWhere('phone_e164', 'like', "%{$digits}%");
                }
            });
        }

        $sort = in_array($filters['sort'] ?? null, ['created_at', 'last_contact_at', 'first_name', 'last_name', 'lifecycle_stage'], true) ? Typed::string($filters['sort']) : 'created_at';

        return $query->orderBy($sort, ($filters['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc')->paginate($perPage);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'lifecycle_stage' => CustomerLifecycleStage::class,
            'health_score' => 'integer',
            'churn_risk' => 'decimal:3',
            'lifetime_value_cents' => 'integer',
            'first_hired_at' => 'datetime',
            'last_contact_at' => 'datetime',
            'last_job_at' => 'datetime',
            'sms_opt_in' => 'boolean',
            'email_opt_in' => 'boolean',
        ];
    }

    /** @return array{user_id: int, name: string, email: ?string, phone: ?string, jobs: int, job_id: int, next_job_at: ?string, last_job_at: ?string, work_done_cents: int, unpriced: int, ahead: bool} */
    private static function accountRow(object $row, User $person, ?Appointment $ahead): array
    {
        $name = trim($person->first_name.' '.$person->last_name);
        $lastJob = Typed::filled(data_get($row, 'last_job_at'));

        return [
            'user_id' => $person->id,
            'name' => $name !== '' ? $name : ($person->email !== '' ? $person->email : Typed::string($person->phone)),
            'email' => $person->email,
            'phone' => $person->phone,
            'jobs' => Typed::int(data_get($row, 'jobs')),
            'job_id' => $ahead instanceof Appointment ? $ahead->id : Typed::int(data_get($row, 'latest_id')),
            'next_job_at' => $ahead?->scheduled_at?->toIso8601String(),
            'last_job_at' => $lastJob !== null ? Date::parse($lastJob)->toIso8601String() : null,
            'work_done_cents' => (int) round(Typed::float(data_get($row, 'work_done')) * 100),
            'unpriced' => Typed::int(data_get($row, 'unpriced')),
            'ahead' => $ahead instanceof Appointment,
        ];
    }

    /**
     * The finished jobs each customer is credited with, grouped by customer.
     *
     * @param  list<int>  $ids
     */
    private static function finishedJobs(array $ids): \Illuminate\Database\Query\Builder
    {
        return DB::table('customers as c')
            ->join('appointments as a', static function (JoinClause $join): void {
                $join->on('a.company_id', '=', 'c.company_id')
                    ->where('a.status', 'completed')
                    ->whereNull('a.deleted_at')
                    ->where(static fn (QueryBuilder $on): QueryBuilder => $on->whereColumn('a.customer_id', 'c.id')
                        // By account only for a job with no record: one with another record is that record's, or not on file.
                        ->orWhere(static fn (QueryBuilder $account): QueryBuilder => $account->whereNull('a.customer_id')->whereNotNull('c.user_id')->whereColumn('a.user_id', 'c.user_id')));
            })
            ->whereIn('c.id', $ids)
            ->groupBy('c.id');
    }

    /** The accounts the app files a job under when it has no email for the customer (Appointment::standsInForTheCustomer). */
    /** @return Builder<User> */
    private static function standIns(): Builder
    {
        return User::query()->where('email', 'like', 'offplatform+%')->select('id');
    }
}
