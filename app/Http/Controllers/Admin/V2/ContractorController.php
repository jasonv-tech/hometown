<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Actions\Entitlements\EntitlementWriter;
use App\Enums\Entitlements\EntitlementSource;
use App\Enums\RankTier;
use App\Http\Controllers\Controller;
use App\Http\Support\FeatureChecklist;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\ContractorConnection;
use App\Models\JobReferral;
use App\Models\Review;
use App\Models\User;
use App\Models\UsLocation;
use App\Support\Offer;
use App\Support\Typed;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;

class ContractorController extends Controller
{
    public function index(Request $request): Response
    {
        $contractors = $this->contractorsPage($request);

        $rows = $this->rowsFor($contractors);

        $pendingCount = User::query()->where('is_contractor', true)
            ->where('contractor_status', 'pending')
            ->count();

        return Inertia::render('contractors/index', [
            'contractors' => [
                'data' => $rows->all(),
                'meta' => [
                    'current_page' => $contractors->currentPage(),
                    'last_page' => $contractors->lastPage(),
                    'per_page' => $contractors->perPage(),
                    'total' => $contractors->total(),
                ],
            ],
            'filters' => $request->only(['q', 'tier', 'xp_min', 'sort']),
            'tiers' => array_map(fn (RankTier $t): array => ['value' => $t->value, 'label' => ucfirst($t->value)], RankTier::cases()),
            'pending_count' => $pendingCount,
        ]);
    }

    public function show(User $contractor): Response
    {
        // Allow viewing this page for any user that owns at least one company , appointment detail links here by
        // company.owner_id, which can be an admin/Hometown account that doesn't carry the is_contractor flag. Requiring
        // is_contractor here produced 404s when the rep clicked "Contractor" on an admin-fallback booking.
        $contractor->load(['companies.listings', 'progress']);
        if (($contractor->is_contractor !== true) && $contractor->companies->isEmpty()) {
            abort(404);
        }

        $companyIds = array_values(array_map(Typed::int(...), $contractor->companies->pluck('id')->all()));

        [$upcoming, $stats, $reputation] = $this->summaryOf($companyIds, $contractor);

        [$recentReferrals, $connections] = $this->networkOf($contractor);

        $zip = trim((string) $contractor->companies->first()?->zipcode);

        return Inertia::render('contractors/detail', [
            'contractor' => $contractor,
            // "Biloxi, MS 39531", or "ZIP 39531" when the town table has no row for it.
            'service_area' => $zip !== '' ? UsLocation::describe($zip) : null,
            'upcoming_appointments' => $upcoming,
            'stats' => $stats,
            'reputation' => $reputation,
            'recent_referrals' => $recentReferrals,
            'connections' => $connections,
            'plan' => $this->plan($contractor),
            'features' => resolve(FeatureChecklist::class)->of($contractor),
        ]);
    }

    /**
     * Keeps a pro on the full plan for some months after the launch giveaway
     * ends: a personal grant (`app_tier2_free_until`), which also takes them
     * off the emails about the end of the free period.
     */
    public function keepFree(Request $request, User $contractor): RedirectResponse
    {
        abort_unless($contractor->is_contractor === true, 404);
        Validator::validate($request->all(), ['months' => ['required', 'integer', 'in:1,3,6,12']]);
        $months = $request->integer('months');

        $ends = Offer::freeUntil();
        $from = $ends instanceof CarbonImmutable && $ends->isFuture() ? $ends : CarbonImmutable::now();
        $until = $from->addMonths($months);
        $contractor->forceFill(['app_tier2_free_until' => $until])->save();
        resolve(EntitlementWriter::class)->grant($contractor, 'bundle.workforce', EntitlementSource::Admin, 'admin:keep-free:'.$contractor->id, $until, grantedBy: $request->user()?->id);

        return back()->with('success', 'Free until '.$until->format('F j, Y').'.');
    }

    public function stopKeepingFree(User $contractor): RedirectResponse
    {
        abort_unless($contractor->is_contractor === true, 404);
        $contractor->forceFill(['app_tier2_free_until' => null])->save();
        resolve(EntitlementWriter::class)->revoke($contractor, EntitlementSource::Admin, 'admin:keep-free:'.$contractor->id);

        return back()->with('success', 'The free extension is off.');
    }

    public function toggleActive(User $contractor): RedirectResponse
    {
        abort_unless($contractor->is_contractor === true, 404);
        $contractor->update(['is_active' => $contractor->is_active !== true]);

        return back()->with('success', $contractor->is_active ? 'Contractor activated.' : 'Contractor suspended.');
    }

    /**
     * The contractors that match the search, tier and XP, sorted as asked.
     *
     * @return LengthAwarePaginator<int, User>
     */
    private function contractorsPage(Request $request): LengthAwarePaginator
    {
        // Include two cohorts in the contractors list: 1. Approved real contractors with at least one company. 2. More
        // in docs/internal/audit/ContractorController.md.
        $query = User::query()
            ->where(function (Builder $q): void {
                $q->where(function (Builder $q1): void {
                    $q1->where('is_contractor', true)
                        ->where('contractor_status', 'approved')
                        ->whereHas('companies', fn (Builder $c): Builder => $c->where('is_admin', false));
                })->orWhereHas('companies', fn (Builder $c): Builder => $c->where('is_admin', true));
            })
            ->with(['companies:id,name,owner_id,is_active,is_admin,zipcode,service_area,service_radius_km,business_phone,business_email,primary_specialty', 'progress:id,user_id,total_xp,rank_tier']);

        if (($q = trim($request->string('q')->toString())) !== '') {
            $query->where(function (Builder $sub) use ($q): void {
                $sub->where('first_name', 'like', "%{$q}%")
                    ->orWhere('last_name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            });
        }

        // Tier filter, stored on UserProgress.rank_tier. If absent, derive from total_xp.
        $tier = RankTier::tryFrom($request->string('tier')->toString())?->value;
        if ($tier !== null) {
            $query->whereHas('progress', fn (Builder $q): Builder => $q->where('rank_tier', $tier));
        }

        $xpMin = $request->integer('xp_min', 0);
        if ($xpMin > 0) {
            $query->whereHas('progress', fn (Builder $q): Builder => $q->where('total_xp', '>=', $xpMin));
        }

        $sort = $request->query('sort', 'latest');
        if ($sort === 'xp') {
            $query->leftJoin('user_progress', 'users.id', '=', 'user_progress.user_id')
                ->orderByDesc('user_progress.total_xp')
                ->select('users.*');
        } else {
            $query->latest();
        }

        return $query->paginate(25)->withQueryString();
    }

    /**
     * Each contractor with their jobs, referrals and connections counted.
     *
     * @param  LengthAwarePaginator<int, User>  $contractors
     * @return Collection<int, array{id?: int<0, max>, first_name?: string|null, last_name?: string|null, email?: string, phone?: string|null, language?: string, timezone?: string, is_contractor?: bool|null, is_active?: bool, joined_at?: string|null, deleted_at?: string|null, created_at?: string|null, updated_at?: string|null, country?: string, email_notifications?: bool, sms_notifications?: bool, notify_email_for_updates?: bool, notify_sms_for_updates?: bool, profile_picture?: string|null, deletion_requested_at?: string|null, role?: string, is_dual_profile?: bool, active_profile?: string, email_verified_at?: string|null, contractor_status?: 'approved'|'pending'|'rejected', contractor_reviewed_at?: string|null, contractor_reviewed_by?: int<0, max>|null, contractor_rejection_reason?: string|null, admin_v2_opt_in?: bool, portal_v2_enabled?: bool, magic_link_hash?: string|null, magic_link_expires_at?: string|null, contractor_account_status?: 'active'|'suspended', contractor_verification_status?: 'rejected'|'under_review'|'unverified'|'verified', verification_submitted_at?: string|null, verification_reviewed_at?: string|null, verification_reviewed_by?: int<0, max>|null, verification_rejection_reason?: string|null, admin_verification_notes?: string|null, app_tier1_active?: bool, app_tier2_active?: bool, app_entitlements_synced_at?: string|null, app_tier1_free_until?: string|null, app_tier2_free_until?: string|null, referred_by?: int<0, max>|null, referral_credited_at?: string|null, quiet_hours_enabled?: bool, quiet_start?: int<0, max>, quiet_end?: int<0, max>, ai_daily_budget_override?: int<0, max>|null, quiet_follows_hours?: bool, offer_exempt?: bool, capabilities_version?: int<0, max>, can_switch_profiles?: bool, email_verified?: bool, avatar_url?: string|null, reputation: array{tier: string, xp: int, jobs: int, referrals_given: int, referrals_received: int, connections: int}, ...<string, mixed>}>
     */
    private function rowsFor(LengthAwarePaginator $contractors): Collection
    {
        // Hydrate counts in one shot so the list view can show jobs/referrals. Users don't carry a company_id,
        // companies.owner_id is the link.
        $userIds = array_map(static fn (User $user): int => $user->id, $contractors->items());
        $companyIds = Company::query()->whereIn('owner_id', $userIds)->pluck('id')->all();
        $jobCounts = Appointment::query()->whereIn('company_id', $companyIds)->toBase()
            ->selectRaw('company_id, COUNT(*) as total')->groupBy('company_id')->pluck('total', 'company_id');
        $referralsOut = JobReferral::query()->whereIn('from_user_id', $userIds)->toBase()
            ->selectRaw('from_user_id, COUNT(*) as total')->groupBy('from_user_id')->pluck('total', 'from_user_id');
        $referralsIn = JobReferral::query()->whereIn('to_user_id', $userIds)->toBase()
            ->selectRaw('to_user_id, COUNT(*) as total')->groupBy('to_user_id')->pluck('total', 'to_user_id');
        $connections = ContractorConnection::query()->whereIn('user_id', $userIds)->where('status', 'accepted')->toBase()
            ->selectRaw('user_id, COUNT(*) as total')->groupBy('user_id')->pluck('total', 'user_id');

        return collect($contractors->items())->map(static function (User $u) use ($jobCounts, $referralsOut, $referralsIn, $connections): array {
            $companyId = $u->companies->first()?->id;
            $xp = Typed::int($u->progress->total_xp ?? 0);
            $tier = Typed::filled($u->progress?->rank_tier) ?? RankTier::fromXp($xp)->value;

            return array_merge($u->toArray(), [
                'reputation' => [
                    'tier' => $tier,
                    'xp' => $xp,
                    'jobs' => Typed::int($jobCounts[$companyId] ?? 0),
                    'referrals_given' => Typed::int($referralsOut[$u->id] ?? 0),
                    'referrals_received' => Typed::int($referralsIn[$u->id] ?? 0),
                    'connections' => Typed::int($connections[$u->id] ?? 0),
                ],
            ]);
        });
    }

    /**
     * The pro's upcoming jobs, totals and reputation.
     *
     * @param  list<int>  $companyIds
     * @return array{Collection<int, array{id: int<0, max>, scheduled_at: string|null, status: string, service: string, customer: string|null, price: float|null, price_min: numeric-string|null, price_max: numeric-string|null}>, array{total_appointments: int<0, max>, completed: int<0, max>, upcoming: int<0, max>, past_due: int<0, max>, rating: float|null, reviews: int}, array{tier: 'apprentice'|'ascended'|'expert'|'grandmaster'|'initiate'|'journeyman'|'legendary'|'master'|'mythic'|'sovereign', xp: int, next_tier: 'apprentice'|'ascended'|'expert'|'grandmaster'|'initiate'|'journeyman'|'legendary'|'master'|'mythic'|'sovereign'|null, next_tier_min_xp: int|null, perks: array<int, string>, priority_boost: float, referrals_given: int<0, max>, referrals_received: int<0, max>, connections_count: int<0, max>}}
     */
    private function summaryOf(array $companyIds, User $contractor): array
    {
        // Still ahead, as the count below and the pro's own pages have them: no cancelled job with a
        // date to come, and each named for its customer, not for the pro a text booking is filed under.
        $upcoming = Appointment::query()
            ->with('listing:id,title')
            ->withWhoItIsFor()
            ->whereIn('company_id', $companyIds)
            ->stillToCome()
            ->orderBy('scheduled_at')
            ->limit(25)
            ->get()
            ->map(fn (Appointment $a): array => [
                'id' => $a->id,
                'scheduled_at' => $a->scheduled_at?->toIso8601String(),
                'status' => $a->status,
                'service' => Typed::filled($a->display_service_title) ?? 'Appointment',
                'customer' => $a->customerLabel(),
                'price' => $a->price,
                'price_min' => $a->price_min,
                'price_max' => $a->price_max,
            ]);

        $stats = [
            'total_appointments' => Appointment::query()->whereIn('company_id', $companyIds)->count(),
            'completed' => Appointment::query()->whereIn('company_id', $companyIds)->where('status', 'completed')->count(),
            // Still to come and to close, as the pro's own pages count them: not a cancelled job
            // with a date to come, nor one this morning nobody closed.
            'upcoming' => Appointment::query()->whereIn('company_id', $companyIds)->stillToCome()->count(),
            'past_due' => Appointment::query()->whereIn('company_id', $companyIds)->toClose()->count(),
            // From the reviews, as the pro's own pages, the listings and Homie give it: one customer
            // who rated two jobs is one review, and the job ratings counted them twice.
            'rating' => Review::ratingAcross($companyIds),
            'reviews' => array_sum(array_column(Review::ratingsOf($companyIds), 'count')),
        ];

        $xp = Typed::int($contractor->progress->total_xp ?? 0);
        $tier = RankTier::tryFrom(Typed::string($contractor->progress?->rank_tier)) ?? RankTier::fromXp($xp);

        $reputation = [
            'tier' => $tier->value,
            'xp' => $xp,
            'next_tier' => $tier->nextTier()?->value,
            'next_tier_min_xp' => $tier->nextTier()?->minXp(),
            'perks' => $tier->perks(),
            'priority_boost' => $tier->priorityBoost(),
            'referrals_given' => JobReferral::query()->where('from_user_id', $contractor->id)->count(),
            'referrals_received' => JobReferral::query()->where('to_user_id', $contractor->id)->count(),
            'connections_count' => ContractorConnection::query()->where('user_id', $contractor->id)->where('status', 'accepted')->count(),
        ];

        return [$upcoming, $stats, $reputation];
    }

    /**
     * The pro's recent referrals and connections.
     *
     * @return array{Collection<int, array{id: int<0, max>, status: 'cancelled'|'claimed'|'expired'|'open', direction: 'in'|'out', counterparty: string, service: string, created_at: string|null}>, Collection<int, array{id: int<0, max>, user: array{id: int<0, max>, name: string, email: string}, trust_level: int<0, max>, created_at: string|null}>}
     */
    private function networkOf(User $contractor): array
    {
        $recentReferrals = JobReferral::query()
            ->where(function (Builder $q) use ($contractor): void {
                $q->where('from_user_id', $contractor->id)->orWhere('to_user_id', $contractor->id);
            })
            ->with(['from:id,first_name,last_name', 'to:id,first_name,last_name', 'appointment:id,listing_id', 'appointment.listing:id,title'])
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn (JobReferral $r): array => [
                'id' => $r->id,
                'status' => $r->status,
                'direction' => $r->from_user_id === $contractor->id ? 'out' : 'in',
                'counterparty' => $r->from_user_id === $contractor->id
                    ? $this->fullName($r->to)
                    : $this->fullName($r->from),
                'service' => $r->appointment?->listing->title ?? '—',
                'created_at' => $r->created_at?->toIso8601String(),
            ]);

        $connections = ContractorConnection::query()
            ->where('user_id', $contractor->id)
            ->where('status', 'accepted')
            ->with(['contact:id,first_name,last_name,email'])
            ->limit(20)
            ->get()
            ->map(fn (ContractorConnection $c): array => [
                'id' => $c->id,
                'user' => $c->contact !== null ? [
                    'id' => $c->contact->id,
                    'name' => $this->fullName($c->contact),
                    'email' => $c->contact->email,
                ] : null,
                'trust_level' => $c->trust_level ?? 0,
                'created_at' => $c->created_at?->toIso8601String(),
            ])
            ->filter(static fn (array $c): bool => $c['user'] !== null)
            ->values();

        return [$recentReferrals, $connections];
    }

    /** What this pro has now, and what happens when the giveaway ends.
     * @return array<string, mixed> */
    private function plan(User $contractor): array
    {
        $ends = Offer::freeUntil();
        $kept = collect([$contractor->app_tier1_free_until, $contractor->app_tier2_free_until])->filter(static fn (mixed $date): bool => $date instanceof CarbonInterface)->max();

        return [
            'paying' => $contractor->app_tier2_active ? 'Workforce' : ($contractor->app_tier1_active ? 'Pro' : null),
            'giveaway_ends' => $ends?->toDateString(),
            'giveaway_active' => Offer::isFree(),
            'kept_free_until' => $kept instanceof CarbonInterface && $kept->isFuture() && (! $ends instanceof CarbonImmutable || $kept->gt($ends))
                ? $kept->toDateString()
                : null,
        ];
    }

    private function fullName(?User $user): string
    {
        return Typed::filled(trim($user?->first_name.' '.$user?->last_name)) ?? 'Unknown';
    }
}
