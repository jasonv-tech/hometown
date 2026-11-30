<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicApi\V1\Business;

use App\Actions\Referrals\AcceptReferralAction;
use App\Exceptions\Domain\DomainException;
use App\Exceptions\PublicApi\Problem;
use App\Http\Controllers\PublicApi\V1\Business\Concerns\ServesTheBusiness;
use App\Models\Appointment;
use App\Models\ContractorConnection;
use App\Models\JobReferral;
use App\Models\User;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Jobs handed between connected pros through the Business API: the ones the pro sent or got, a new hand-off to a
 * connection with a commission of at most 20 %, and accepting one.
 */
final class ReferralsController
{
    use ServesTheBusiness;

    public function index(Request $request): JsonResponse
    {
        $me = $this->subject()->userId;
        $query = JobReferral::query()->where(static fn (Builder $q): Builder => $q->where('from_user_id', $me)->orWhere('to_user_id', $me));

        return $this->page($request, $query, $this->present(...));
    }

    public function store(Request $request): JsonResponse
    {
        $data = ValidInput::of($request->all(), [
            'appointment' => ['required', 'string', 'starts_with:apt_'], 'to' => ['required', 'string', 'starts_with:con_'],
            'reason' => ['nullable', 'string', 'max:500'], 'commission_bps' => ['required', 'integer', 'min:0', 'max:2000'],
        ]);
        $appointment = $this->one(Appointment::query()->where('company_id', $this->subject()->companyId), Typed::string($data['appointment'] ?? null), 'appointment');
        $connection = $this->one(ContractorConnection::query()->where('user_id', $this->subject()->userId)->where('status', 'accepted'), Typed::string($data['to'] ?? null), 'connection');
        $recipient = User::query()->find($connection->connected_user_id);
        if (! $recipient instanceof User || ! $recipient->canAcceptPublicJobs()) {
            throw Problem::make('validation_failed', 'That pro is not approved to receive referred jobs yet.', 'to');
        }

        if (JobReferral::query()->where('appointment_id', $appointment->id)->where('status', JobReferral::STATUS_OPEN)->where(static fn (Builder $q): Builder => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->exists()) {
            throw Problem::make('referral_not_open', 'This job already has a referral waiting for an answer.', 'appointment');
        }

        $referral = JobReferral::query()->create([
            'appointment_id' => $appointment->id, 'from_user_id' => $this->subject()->userId, 'to_user_id' => $recipient->id,
            'status' => JobReferral::STATUS_OPEN, 'reason' => $data['reason'] ?? null, 'commission_bps' => ($data['commission_bps'] ?? null), 'expires_at' => now()->addDays(3),
        ]);

        return new JsonResponse($this->present($referral), 201);
    }

    public function accept(string $id, AcceptReferralAction $accept): JsonResponse
    {
        $referral = $this->one(JobReferral::query()->where('to_user_id', $this->subject()->userId), $id, 'referral');
        if (! $referral->isOpen()) {
            throw Problem::make('referral_not_open', 'This referral was already answered or expired.');
        }

        try {
            $fresh = $accept->execute($referral, $this->pro());
        } catch (DomainException $domainException) {
            throw Problem::make('referral_not_open', $domainException->getMessage());
        }

        return new JsonResponse($this->present($fresh));
    }

    /** @return array<string, mixed> */
    private function present(JobReferral $referral): array
    {
        $appointment = Appointment::query()->find($referral->appointment_id);

        return [
            'id' => $referral->publicId(), 'object' => 'referral', 'status' => $referral->status,
            'direction' => $referral->from_user_id === $this->subject()->userId ? 'sent' : 'received',
            'appointment' => $appointment?->publicId(), 'commission_bps' => (int) $referral->commission_bps, 'reason' => $referral->reason,
            'expires_at' => $this->at($referral->expires_at), 'created_at' => $this->at($referral->created_at),
        ];
    }
}
