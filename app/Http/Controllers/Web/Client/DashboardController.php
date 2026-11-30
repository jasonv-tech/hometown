<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Client;

use App\Http\Controllers\Controller;
use App\Http\Support\CustomerAppointmentCard;
use App\Http\Support\PendingClientInvite;
use App\Models\Appointment;
use App\Models\Bookmark;
use App\Models\ChatThread;
use App\Models\ClientInvite;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Support\Timezone;
use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;

final class DashboardController extends Controller
{
    /**
     * Client home: stats, next appointment hero, recent AI chats, things to do.
     */
    public function index(Request $request): Factory|View
    {
        $user = $this->actor($request);
        $userId = (int) $user->id;

        [$upcoming, $completed, $pendingReviews] = $this->jobsOf($userId);

        [$outstandingInvoices, $favoriteCompanies, $connectedCompanies] = $this->prosOf($userId);

        // An invitation waiting on this account. Unverified, the code is the step left, or the pro never shows up and
        // nothing says why. Verified (the owner took the account back with a password reset or Google), the owner
        // accepts it on the invitation's page: nothing accepts an invitation someone else may have picked for them.
        $pendingInvite = PendingClientInvite::forAccount($request, $user);

        [$recentAiChats, $stats] = $this->chatsAndStats($userId, $pendingReviews);

        return view('web.portal.client.v2.dashboard', [
            'upcoming' => $upcoming,
            // With nothing ahead, the visit whose day passed without the pro closing it.
            'waiting' => $upcoming->isEmpty() && ((($waiting = Appointment::bookedBy($userId)->pastDue()->with(['company:id,name,logo_url', 'listing:id,title'])->orderByDesc('scheduled_at')->first()) !== null))
                ? CustomerAppointmentCard::of($waiting)
                : null,
            'recentCompleted' => $completed,
            'pendingReviews' => $pendingReviews,
            'outstandingInvoices' => $outstandingInvoices,
            'recentAiChats' => $recentAiChats,
            'favoriteCompanies' => $favoriteCompanies,
            'connectedCompanies' => $connectedCompanies,
            'pendingInvite' => $pendingInvite instanceof ClientInvite ? [
                'company_name' => $pendingInvite->company?->name,
                'email' => $user->email,
                'accept_url' => $user->hasVerifiedEmail() ? route('hub.invite.detail', $pendingInvite->token) : null,
            ] : null,
            'stats' => $stats,
        ]);
    }

    /**
     * The client's recent assistant chats and the dashboard counts.
     *
     * @param  int<0, max>  $userId
     * @param  Collection<int, array<string, mixed>>  $pendingReviews
     * @return array{Collection<int, array{id: int<0, max>, updated_at: string|null, preview: string}>, array{upcoming: int<0, max>, completed: int<0, max>, pending_reviews: int<0, max>, outstanding_total: (float|int), spend_ytd: float}}
     */
    private function chatsAndStats(int $userId, Collection $pendingReviews): array
    {
        $recentAiChats = ChatThread::whereHas('participants', fn (QueryBuilder $q): QueryBuilder => $q->where('user_id', $userId))
            ->where('is_ai_chat', true)
            ->whereNull('appointment_id')
            ->with(['messages' => fn (QueryBuilder $q): QueryBuilder => $q->latest()->limit(1)])
            ->orderByDesc('updated_at')
            ->limit(4)
            ->get()
            ->map(fn (ChatThread $t): array => [
                'id' => $t->id,
                'updated_at' => $t->updated_at?->toIso8601String(),
                'preview' => $t->messages->first()->content ?? 'New conversation',
            ]);

        $stats = [
            // The same jobs the list above shows: a booking whose day has passed is not coming up.
            'upcoming' => Appointment::bookedBy($userId)->ahead()->count(),
            'completed' => Appointment::bookedBy($userId)
                ->where('status', 'completed')
                ->count(),
            'pending_reviews' => $pendingReviews->count(),
            'outstanding_total' => Invoice::owedCents(Invoice::where('user_id', $userId)->where('status', Invoice::STATUS_ISSUED)) / 100,
            'spend_ytd' => (float) Invoice::where('user_id', $userId)
                ->where('status', Invoice::STATUS_PAID)
                ->where('paid_at', '>=', now(Timezone::BUSINESS)->startOfYear()->utc())
                ->sum('total'),
        ];

        return [$recentAiChats, $stats];
    }

    /**
     * The client's upcoming jobs, the last ones done, and the ones waiting for a review.
     *
     * @param  int<0, max>  $userId
     * @return array{Collection<int, array<string, mixed>>, Collection<int, non-empty-array<string, mixed>>, Collection<int, array<string, mixed>>}
     */
    private function jobsOf(int $userId): array
    {
        $upcoming = Appointment::bookedBy($userId)
            ->ahead()
            ->with(['company:id,name,logo_url', 'listing:id,title'])
            ->soonestFirst()
            ->limit(6)
            ->get()
            ->map(CustomerAppointmentCard::of(...));

        // Each with when it was marked done, from its history: "Completed, 7h ago" counted from the visit's hour.
        $completed = Appointment::bookedBy($userId)
            ->where('status', 'completed')
            ->with(['company:id,name,logo_url', 'listing:id,title'])
            ->withMax(['histories as done_at' => fn (QueryBuilder $history): QueryBuilder => $history->where('status', 'completed')], 'created_at')
            ->orderByDesc('updated_at')
            ->limit(4)
            ->get()
            ->map(fn (Appointment $job): array => [
                ...CustomerAppointmentCard::of($job),
                'completed_at' => Typed::filled($job->getAttribute('done_at')) !== null ? Date::parse(Typed::string($job->getAttribute('done_at')), 'UTC')->toIso8601String() : null,
            ]);

        $pendingReviews = Appointment::bookedBy($userId)
            ->awaitingARating()
            ->with(['company:id,name,logo_url', 'listing:id,title'])
            ->orderByDesc('updated_at')
            ->limit(5)
            ->get()
            ->map(CustomerAppointmentCard::of(...));

        return [$upcoming, $completed, $pendingReviews];
    }

    /**
     * What the client owes, and the pros they saved or are connected with.
     *
     * @param  int<0, max>  $userId
     * @return array{Collection<int, array{id?: int<0, max>, number?: string, user_id?: int<0, max>, company_id?: int<0, max>, amount?: numeric-string, currency?: string, status?: 'draft'|'issued'|'paid'|'void', created_at?: string|null, updated_at?: string|null, appointment_id?: int<0, max>|null, issued_at?: string|null, due_at?: string|null, paid_at?: string|null, subtotal?: numeric-string, tax?: numeric-string, total?: numeric-string, notes?: string|null, quote_id?: int<0, max>|null, customer_id?: int<0, max>|null, stripe_payment_intent_id?: string|null, owed: (float|int)}>, Collection<int, Model>, Collection<int, array{id: int<0, max>, name: string|null, logo_url: string|null, brand_color: string|null, phone: string|null, email: string|null, service: mixed}>}
     */
    private function prosOf(int $userId): array
    {
        // Each with what is left to pay after a deposit or a part paid, as the pro's Payments reads it.
        $outstandingInvoices = Invoice::where('user_id', $userId)
            ->whereIn('status', [Invoice::STATUS_ISSUED])
            ->with(['company:id,name,logo_url'])
            ->withWhatWasPaid()
            ->orderBy('due_at')
            ->limit(5)
            ->get()
            ->map(fn (Invoice $invoice): array => [...$invoice->toArray(), 'owed' => $invoice->owedOnIt() / 100]);

        // Favorited contractors (Bookmark polymorphic on Company), used in dashboard "Pros" tile + re-book CTAs
        $favoriteCompanies = Bookmark::where('user_id', $userId)
            ->where('bookmarkable_type', Company::class)
            ->with(['bookmarkable:id,name,logo_url,brand_color,primary_specialty'])
            ->orderByDesc('created_at')
            ->limit(6)
            ->get()
            ->map(fn (Bookmark $b): ?Model => $b->bookmarkable)
            ->filter()
            ->values();

        // The pros whose records this account is tied to (an accepted invitation, or a past appointment the CRM
        // backfill linked). Without them, accepting landed on a home that never named the pro, and it looked like
        // nothing had happened.
        $companies = Company::withoutEagerLoads()
            ->whereIn('id', Customer::where('user_id', $userId)->select('company_id'))
            ->where('is_active', true)
            ->orderBy('name')
            ->limit(6)
            ->with('owner:id,phone')
            ->get(['id', 'owner_id', 'name', 'logo_url', 'brand_color', 'business_phone', 'business_email']);
        // What each pro invited them about, from the invitation they accepted.
        $services = ClientInvite::where('consumed_by_user_id', $userId)
            ->whereIn('company_id', $companies->pluck('id'))
            ->whereNotNull('prefilled_service_type')
            ->latest('consumed_at')
            ->pluck('prefilled_service_type', 'company_id');
        $connectedCompanies = $companies->map(fn (Company $c): array => [
            'id' => $c->id,
            'name' => $c->name,
            'logo_url' => $c->logo_url,
            'brand_color' => $c->brand_color,
            'phone' => $c->phoneForItsCustomers(),
            'email' => $c->business_email,
            'service' => $services[$c->id] ?? null,
        ]);

        return [$outstandingInvoices, $favoriteCompanies, $connectedCompanies];
    }
}
