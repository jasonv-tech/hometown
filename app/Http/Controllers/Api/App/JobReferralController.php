<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\App;

use App\Actions\Referrals\AcceptReferralAction;
use App\Actions\Referrals\ReferJobAction;
use App\Contracts\Services\ProviderSearchServiceContract;
use App\Exceptions\Domain\DomainException;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\JobReferral;
use App\Models\Money\ReferralSettlement;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Pro-to-pro JOB referrals from the app: a contractor who can't take a job refers it to a trusted pro nearby (mockup
 * slide 5). Reuses the existing ProviderSearchService to surface nearby pros and the JobReferral model to record the
 * hand-off.
 */
class JobReferralController extends Controller
{
    public function __construct(private readonly ProviderSearchServiceContract $providers) {}

    /**
     * Top pros near the job, matched by the job's service and the customer's area, without the referring pro's own
     * businesses. Only the pro handling the job sees them: otherwise any pro could list jobs and pros by id.
     */
    public function nearbyPros(Request $request, int $appointmentId): JsonResponse
    {
        $user = $this->actor($request);
        $appointment = Appointment::query()->find($appointmentId);
        if (! $appointment instanceof Appointment) {
            return response()->json(['error' => 'Job not found.'], 404);
        }

        if (! $this->ownsJob($user, $appointment)) {
            return response()->json(['error' => 'Not your job to refer.'], 403);
        }

        $service = Typed::filled($appointment->service_title) ?? Typed::filled($appointment->service_intent) ?? 'home services';
        $zip = Typed::filled($request->query('zip')) ?? Typed::filled($appointment->company?->address?->zipcode) ?? Typed::filled($user->company?->address?->zipcode);

        try {
            $options = $this->providers->search(serviceType: $service, zipcode: $zip, possibleTags: [Str::lower(trim($service))])['options'];
        } catch (Throwable $throwable) {
            Log::warning('nearbyPros search failed: '.$throwable->getMessage());
            $options = [];
        }

        $mine = $user->companies()->pluck('id')->all();
        $owners = Company::query()->whereKey(array_map(static fn (array $option): int => Typed::int($option['company_id'] ?? null), $options))->pluck('owner_id', 'id');
        // The pro's favorites first, wherever they work; a favorite nearby keeps its rating and its first opening.
        $favorites = ProFavoritesController::favoritesOf($user);
        $starred = array_column($favorites, 'company_id');
        $pros = [];
        foreach ($options as $option) {
            $companyId = Typed::int($option['company_id'] ?? null);
            $owner = $owners->get($companyId);
            if ($owner !== null && ! in_array($companyId, $mine, true)) {
                $pros[] = ['company_id' => $companyId, 'owner_user_id' => $owner, 'company_name' => $option['company_name'] ?? 'A local pro', 'rating' => $option['rating'] ?? null, 'earliest_available' => $this->earliest($option), 'favorite' => in_array($companyId, $starred, true)];
            }
        }

        $nearby = array_column($pros, 'company_id');
        $pros = [...array_values(array_filter($favorites, static fn (array $pro): bool => ! in_array($pro['company_id'], $nearby, true))), ...$pros];
        usort($pros, static fn (array $a, array $b): int => (int) $b['favorite'] <=> (int) $a['favorite']);

        return response()->json(['pros' => $pros]);
    }

    /**
     * Hands the job to the Hometown team to place by hand. Where no pro has signed up in the area the list of nearby
     * pros is empty, and the screen that exists to pass work on was a dead end exactly where a pro needed it. A
     * referral with no recipient is that hand-off: open and unclaimed, waiting for a person.
     */
    public function toStaff(Request $request, ReferJobAction $refer): JsonResponse
    {
        $user = $this->actor($request);
        $valid = $this->validInput($request, [
            'appointment_id' => ['required', 'integer', 'exists:appointments,id'],
            'reason' => ['sometimes', 'nullable', 'string', 'max:500'],
        ]);

        $referral = $this->handOff($refer, $user, $valid, null);
        if (! $referral instanceof JobReferral) {
            return $referral;
        }

        return response()->json(['data' => ['id' => $referral->id, 'status' => $referral->status, 'to_user_id' => $referral->to_user_id]], 201);
    }

    /**
     * Hands the job to another pro, who is told. Only a pro the network trusts can receive one (admin-verified, the
     * same filter nearbyPros applies), which also stops a stale or forged recipient; any active pro can pass one on.
     */
    public function store(Request $request, ReferJobAction $refer): JsonResponse
    {
        $user = $this->actor($request);
        $valid = $this->validInput($request, [
            'appointment_id' => ['required', 'integer', 'exists:appointments,id'],
            'to_user_id' => ['required', 'integer', 'exists:users,id'],
            'reason' => ['sometimes', 'nullable', 'string', 'max:500'],
            // At most 20 %: the cap the referral terms set for every hand-off.
            'commission_bps' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:2000'],
        ]);

        $recipientId = Typed::int($valid['to_user_id'] ?? null);
        if ($recipientId === $user->id) {
            return response()->json(['error' => 'You cannot refer a job to yourself.'], 422);
        }

        $recipient = User::query()->find($recipientId);
        if (! $recipient instanceof User || ! $recipient->canAcceptPublicJobs()) {
            return response()->json(['error' => 'That pro is not approved to receive referred jobs yet.'], 422);
        }

        $referral = $this->handOff($refer, $user, $valid, $recipient);
        if (! $referral instanceof JobReferral) {
            return $referral;
        }

        return response()->json(['referral' => $referral->load('to:id,first_name,last_name')], 201);
    }

    /**
     * Referrals waiting for the signed-in pro. The app could send a referral and never answer one: accept and cancel existed only on
     * the web portal, and the push notification deep-linked to the appointment rather than to a decision. So a pro who
     * was handed a job had to be told to open a browser, which nobody does on a ladder.
     */
    /** What the pro owes or is owed for referred jobs; paying opens the portal, where Stripe takes the money. */
    public function settlements(Request $request): JsonResponse
    {
        return response()->json([
            'data' => ReferralSettlement::listFor($this->actor($request)),
            'settle_url' => route('portal.contractor.referrals'),
        ]);
    }

    public function inbox(Request $request): JsonResponse
    {
        $user = $this->actor($request);

        $referrals = JobReferral::query()
            ->where('to_user_id', $user->id)
            ->where('status', JobReferral::STATUS_OPEN)
            ->with(['appointment:id,service_title,service_address,scheduled_at,price_min,price_max'])
            ->latest()
            ->limit(50)
            ->get();

        return response()->json([
            'data' => $referrals->map(fn (JobReferral $r): array => [
                'id' => $r->id,
                'reason' => $r->reason,
                // The cut the pro who passed it asks for, in basis points, shown before the job is taken.
                'commission_bps' => $r->commission_bps,
                'expires_at' => $r->expires_at?->toIso8601String(),
                'from_user_id' => $r->from_user_id,
                'appointment' => $r->appointment !== null ? [
                    'id' => $r->appointment->id,
                    'service_title' => $r->appointment->service_title,
                    'service_address' => $r->appointment->service_address,
                    'scheduled_at' => $r->appointment->scheduled_at?->toIso8601String(),
                    'price_min' => $r->appointment->price_min,
                    'price_max' => $r->appointment->price_max,
                ] : null,
            ])->all(),
        ]);
    }

    /** Take the job. Same action the web portal runs, so both agree. */
    public function accept(Request $request, JobReferral $referral): JsonResponse
    {
        $user = $this->actor($request);

        if ($referral->to_user_id !== $user->id) {
            return response()->json(['message' => 'That referral is not yours.'], 403);
        }

        try {
            $fresh = resolve(AcceptReferralAction::class)
                ->execute($referral, $user);
        } catch (DomainException $domainException) {
            return response()->json(['message' => $domainException->getMessage()], 422);
        }

        return response()->json(['data' => ['id' => $fresh->id, 'status' => $fresh->status]]);
    }

    /** Pass on it, so the referrer learns and can hand it to someone else. */
    public function decline(Request $request, JobReferral $referral): JsonResponse
    {
        $user = $this->actor($request);

        if ($referral->to_user_id !== $user->id) {
            return response()->json(['message' => 'That referral is not yours.'], 403);
        }

        if (! $referral->isOpen()) {
            return response()->json(['message' => 'This referral is no longer open.'], 422);
        }

        $referral->update(['status' => JobReferral::STATUS_CANCELLED]);

        return response()->json(['data' => ['id' => $referral->id, 'status' => $referral->status]]);
    }

    /**
     * Whether $user is the contractor handling $appointment, i.e. the appointment belongs to one of the user's
     * companies. Guards referrals against IDOR (referring/enumerating other pros' jobs).
     */
    /**
     * Refers the pro's own job, to another pro or to the team; the answer when it can't be.
     *
     * @param  array<string, mixed>  $valid
     */
    private function handOff(ReferJobAction $refer, User $user, array $valid, ?User $recipient): JobReferral|JsonResponse
    {
        $appointment = Appointment::query()->find(Typed::int($valid['appointment_id'] ?? null));
        if (! $appointment instanceof Appointment || ! $this->ownsJob($user, $appointment)) {
            return response()->json(['error' => 'Not your job to refer.'], 403);
        }

        return $refer->execute($user, $appointment, $recipient, Typed::filled($valid['reason'] ?? null), Typed::int($valid['commission_bps'] ?? null))
            ?? response()->json(['error' => 'This job already has a pending referral.'], 409);
    }

    private function ownsJob(User $user, Appointment $appointment): bool
    {
        return $appointment->company_id !== null && $user->companies()->whereKey($appointment->company_id)->exists();
    }

    /**
     * A proposed time is a slot; the app gets one line to show without guessing its shape.
     *
     * @param  array<array-key, mixed>  $option
     */
    private function earliest(array $option): mixed
    {
        $slot = data_get($option, 'proposed_times.0');

        return is_array($slot) ? ($slot['label'] ?? $slot['display'] ?? $slot['start'] ?? $slot['starts_at'] ?? null) : $slot;
    }
}
