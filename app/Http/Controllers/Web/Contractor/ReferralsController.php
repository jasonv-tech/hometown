<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Contractor;

use App\Actions\Money\StartReferralSettlementAction;
use App\Actions\Referrals\AcceptReferralAction;
use App\Actions\Referrals\CancelReferralAction;
use App\Actions\Referrals\PassJobAction;
use App\Http\Controllers\Controller;
use App\Mail\JobReferralReceivedMail;
use App\Models\Appointment;
use App\Models\ContractorConnection;
use App\Models\JobReferral;
use App\Models\Money\ReferralSettlement;
use App\Models\Notification;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

final class ReferralsController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly PassJobAction $passAction,
        private readonly AcceptReferralAction $acceptAction,
        private readonly CancelReferralAction $cancelAction,
    ) {}

    public function index(Request $request): JsonResponse|View
    {
        $user = $this->actor($request);

        $payload = $this->boardOf($user, $request);

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        $payload['settlements'] = ReferralSettlement::listFor($user);

        return view('web.portal.contractor.referrals', $payload);
    }

    public function pass(Request $request): JsonResponse
    {
        $user = $this->actor($request);
        $validated = $this->validInput($request, [
            'appointment_id' => ['nullable', 'integer', 'exists:appointments,id'],
            'to_user_id' => ['nullable', 'integer', 'exists:users,id', 'different:'.$user->id],
            'reason' => ['nullable', 'string', 'max:500'],
            'commission_bps' => ['nullable', 'integer', 'min:0', 'max:2000'],
            'expires_in_hours' => ['nullable', 'integer', 'min:1', 'max:336'],
        ]);

        $appointmentId = Typed::int($validated['appointment_id'] ?? null);
        if ($appointmentId !== 0) {
            $ownsAppointment = Appointment::query()->whereKey($appointmentId)->where('company_id', $user->companies()->first()->id ?? 0)->exists();
            abort_unless($ownsAppointment, 403, 'You can only pass your own appointments.');
        }

        // TRUST GATE (recipient side): a job may only be handed to a pro the network trusts, admin-verified. Passing
        // OUT is allowed for any active pro (the sender isn't checked); only the RECEIVING pro must be approved so an
        // unverified account can't be handed real client work. More in docs/internal/audit/ReferralsController.md.
        $recipientId = Typed::int($validated['to_user_id'] ?? null);
        if ($recipientId !== 0) {
            $recipient = User::query()->find($recipientId);
            abort_unless($recipient instanceof User && $recipient->canAcceptPublicJobs(), 422, 'That pro is not approved to receive referred jobs yet.');
        }

        $referral = $this->passAction->execute([...$validated, 'from_user_id' => $user->id]);
        // A direct referral: its pro hears in the app and by email.
        if ($referral->to_user_id !== null && $referral->to_user_id !== 0) {
            $this->notifyReferralRecipient($referral);
        }

        return response()->json(['success' => true, 'referral' => $this->serialize($referral->refresh()->load(['appointment.listing', 'to:id,first_name,last_name']))]);
    }

    public function accept(Request $request, JobReferral $referral): JsonResponse
    {
        $this->authorize('accept', $referral);
        $referral = $this->acceptAction->execute($referral, $this->actor($request));
        $reward = $this->acceptAction->lastXpReward ?? [];

        return response()->json([
            'success' => true,
            'referral' => $this->serialize($referral->refresh()->load(['appointment.listing', 'from', 'to'])),
            ...($reward !== [] ? [
                'xp_awarded' => $reward['xp_awarded'] ?? 0,
                'level_up' => ($reward['level_up'] ?? false) === true,
                'rank_up' => ($reward['rank_up'] ?? false) === true,
                'new_tier' => $reward['new_tier'] ?? null,
            ] : []),
        ]);
    }

    public function cancel(JobReferral $referral): JsonResponse
    {
        $this->authorize('cancel', $referral);
        $referral = $this->cancelAction->execute($referral);

        return response()->json(['success' => true, 'referral' => $this->serialize($referral->refresh()->load(['appointment.listing']))]);
    }

    /** A commission settles: the payer gets a Stripe Checkout page, or the referrer confirms it was paid directly. */
    public function settle(Request $request, ReferralSettlement $settlement, StartReferralSettlementAction $start): JsonResponse
    {
        Validator::validate($request->all(), ['method' => ['required', 'in:stripe,offline']]);
        try {
            $url = $start->execute($settlement, $this->actor($request), $request->string('method')->toString());
        } catch (RuntimeException $runtimeException) {
            return response()->json(['message' => $runtimeException->getMessage()], 422);
        }

        return response()->json(['url' => $url, 'status' => $settlement->refresh()->status]);
    }

    /**
     * The referrals the pro passed, can take and handled, their jobs, and the pros they can send one to.
     *
     * @return array{passing: array<int, array<string, mixed>>, available: array<int, array<string, mixed>>, history: array<int, array<string, mixed>>, stats: array{passed_count: int<0, max>, claimed_count: int<0, max>, open_count: int<0, max>}, appointments: array<int, array{id: int<0, max>, title: string, scheduled_at: string|null}>, connections: list<array{id: int<0, max>, name: string, email: string}>, preselectedRecipient: array{id: int<0, max>, name: string, email: string}|null}
     */
    private function boardOf(User $user, Request $request): array
    {
        [$passing, $available, $history, $stats] = $this->referralsOf($user);

        // Only appointments still in the acceptance window (scheduled but not
        // yet accepted by the contractor) can be passed. Once accepted or
        // already moving, the job is committed.
        $appointments = Appointment::query()->where('company_id', $user->companies()->first()->id ?? 0)
            ->where('status', 'scheduled')
            ->whereNull('accepted_at')
            ->with('listing:id,title')
            ->orderBy('scheduled_at')
            ->get()
            ->map(static fn (Appointment $a): array => [
                'id' => $a->id,
                'title' => $a->listing->title ?? 'Appointment',
                'scheduled_at' => $a->scheduled_at?->toIso8601String(),
            ])
            ->all();

        [$preselectedRecipient, $connections] = $this->recipientsOf($request, $user);

        return ['passing' => $passing, 'available' => $available, 'history' => $history, 'stats' => $stats, 'appointments' => $appointments, 'connections' => $connections, 'preselectedRecipient' => $preselectedRecipient];
    }

    /**
     * The referrals the pro passed, can take and handled, and their counts.
     *
     * @return array{array<int, array<string, mixed>>, array<int, array<string, mixed>>, array<int, array<string, mixed>>, array{passed_count: int<0, max>, claimed_count: int<0, max>, open_count: int<0, max>}}
     */
    private function referralsOf(User $user): array
    {
        $passing = JobReferral::query()->where('from_user_id', $user->id)
            ->whereIn('status', [JobReferral::STATUS_OPEN, JobReferral::STATUS_CLAIMED])
            ->with(['appointment.listing', 'to:id,first_name,last_name'])
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (JobReferral $r): array => $this->serialize($r))
            ->all();

        $available = JobReferral::query()->where('from_user_id', '!=', $user->id)
            ->where('status', JobReferral::STATUS_OPEN)
            ->where(function (QueryBuilder $q) use ($user): void {
                $q->whereNull('to_user_id')->orWhere('to_user_id', $user->id);
            })
            ->where(function (QueryBuilder $q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->with(['appointment.listing', 'from:id,first_name,last_name'])->latest()
            ->limit(50)
            ->get()
            ->map(fn (JobReferral $r): array => $this->serialize($r))
            ->all();

        $history = JobReferral::query()->where(static function (QueryBuilder $q) use ($user): void {
            $q->where('from_user_id', $user->id)->orWhere('to_user_id', $user->id);
        })
            ->whereIn('status', [JobReferral::STATUS_CLAIMED, JobReferral::STATUS_EXPIRED, JobReferral::STATUS_CANCELLED])
            ->with(['appointment.listing', 'from:id,first_name,last_name', 'to:id,first_name,last_name'])
            ->orderByDesc('updated_at')
            ->limit(50)
            ->get()
            ->map(fn (JobReferral $r): array => $this->serialize($r))
            ->all();

        $stats = [
            'passed_count' => JobReferral::query()->where('from_user_id', $user->id)->count(),
            'claimed_count' => JobReferral::query()->where('to_user_id', $user->id)
                ->where('status', JobReferral::STATUS_CLAIMED)->count(),
            'open_count' => JobReferral::query()->where('from_user_id', $user->id)
                ->where('status', JobReferral::STATUS_OPEN)->count(),
        ];

        return [$passing, $available, $history, $stats];
    }

    /**
     * The pro picked in the link, and the connections a referral can go to.
     *
     * @return array{array{id: int<0, max>, name: string, email: string}|null, list<array{id: int<0, max>, name: string, email: string}>}
     */
    private function recipientsOf(Request $request, User $user): array
    {
        // Optional ?to=<user_id> pre-fills the "Pass a job" form with a
        // specific contractor from the user's network.
        $preselectedRecipient = null;
        $toId = $request->integer('to');
        $recipient = $toId !== 0 ? User::query()->whereKey($toId)->where('is_contractor', true)->first() : null;
        if ($recipient instanceof User) {
            $preselectedRecipient = ['id' => $recipient->id, 'name' => trim($recipient->first_name.' '.$recipient->last_name), 'email' => $recipient->email];
        }

        // Connected contractors available as direct-pass targets.
        $connections = [];
        foreach (ContractorConnection::query()->where('user_id', $user->id)->where('status', 'accepted')->with('contact:id,first_name,last_name,email')->get() as $connection) {
            $contact = $connection->contact;
            if ($contact instanceof User) {
                $connections[] = ['id' => $contact->id, 'name' => trim($contact->first_name.' '.$contact->last_name), 'email' => $contact->email];
            }
        }

        return [$preselectedRecipient, $connections];
    }

    /**
     * Send an in-app notification + email to the contractor receiving the
     * direct referral. Failures are logged but never break the request.
     */
    private function notifyReferralRecipient(JobReferral $referral): void
    {
        $recipient = User::query()->find($referral->to_user_id);
        if (! $recipient instanceof User) {
            return;
        }

        // In the recipient's language.
        $es = str_starts_with(Typed::string($recipient->language, 'en'), 'es');

        try {
            Notification::query()->create([
                'sender_id' => $referral->from_user_id,
                'receiver_id' => $recipient->id,
                'notifiable_type' => JobReferral::class,
                'notifiable_id' => $referral->id,
                'type' => 'job_referral_received',
                'message' => $es
                    ? 'Un contratista te pasó un trabajo. Revísalo en Referidos.'
                    : 'A contractor passed a job to you. Review it in Referrals.',
                'is_read' => false,
                'sent_at' => now(),
            ]);
        } catch (Throwable $throwable) {
            Log::warning('[referral] in-app notification failed', ['error' => $throwable->getMessage()]);
        }

        if ($recipient->email !== '') {
            try {
                Mail::to($recipient->email)
                    ->send(new JobReferralReceivedMail($referral));
            } catch (Throwable $e) {
                Log::warning('[referral] email failed', ['error' => $e->getMessage()]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(JobReferral $referral): array
    {
        return [
            'id' => $referral->id,
            'status' => $referral->status,
            'reason' => $referral->reason,
            'commission_bps' => $referral->commission_bps,
            'expires_at' => $referral->expires_at?->toIso8601String(),
            'claimed_at' => $referral->claimed_at?->toIso8601String(),
            'created_at' => $referral->created_at?->toIso8601String(),
            'appointment' => $referral->appointment !== null ? [
                'id' => $referral->appointment->id,
                'scheduled_at' => $referral->appointment->scheduled_at?->toIso8601String(),
                'listing_title' => $referral->appointment->listing?->title,
            ] : null,
            'from' => $referral->from !== null ? [
                'id' => $referral->from->id,
                'first_name' => $referral->from->first_name,
                'last_name' => $referral->from->last_name,
            ] : null,
            'to' => $referral->to !== null ? [
                'id' => $referral->to->id,
                'first_name' => $referral->to->first_name,
                'last_name' => $referral->to->last_name,
            ] : null,
        ];
    }
}
