<?php

declare(strict_types=1);

namespace App\Actions\Referrals;

use App\Actions\Appointments\HandOverAppointmentAction;
use App\Actions\Gamification\AwardXpAction;
use App\Enums\XpSource;
use App\Exceptions\Domain\DomainException;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\JobReferral;
use App\Models\User;
use App\Notifications\AppointmentNotifier;
use App\Support\Typed;
use Illuminate\Support\Facades\DB;

/**
 * A pro takes a job another pro passed on. The job moves with everything that
 * belongs to it: the hour on the calendar, the conversation with the customer,
 * and the customer, who is told who is coming now.
 */
final class AcceptReferralAction
{
    /** @var array<string, mixed>|null */
    public ?array $lastXpReward = null;

    public function __construct(
        private readonly AwardXpAction $awardXp,
        private readonly HandOverAppointmentAction $handOver,
        private readonly AppointmentNotifier $notifications,
    ) {}

    public function execute(JobReferral $referral, User $claimer): JobReferral
    {
        $passedBy = null;

        $fresh = DB::transaction(function () use ($referral, $claimer, &$passedBy): JobReferral {
            // Two pros answering at once: one takes it, the other is told it is gone.
            $locked = JobReferral::whereKey($referral->id)->lockForUpdate()->firstOrFail();
            if (! $locked->isOpen()) {
                throw new DomainException('This referral is no longer open.');
            }

            $locked->update([
                'to_user_id' => $claimer->id,
                'status' => JobReferral::STATUS_CLAIMED,
                'claimed_at' => now(),
                // Taking the job agrees to its commission, which is settled when the job's invoice is paid.
                'accepted_at' => now(),
                'commission_agreed_at' => (int) $locked->commission_bps > 0 ? now() : null,
            ]);

            $company = $claimer->is_contractor === true ? $claimer->companies()->first() : null;
            $job = Appointment::query()->find(Typed::int($locked->appointment_id));
            if (($job !== null) && ($company !== null)) {
                $passedBy = $this->handOver->execute($job, $company, true);
            }

            return $locked->refresh();
        });

        $handedOver = $fresh->appointment()->with(['user', 'company.owner', 'listing', 'customer'])->first();
        if ($passedBy instanceof Company && $handedOver !== null) {
            $this->notifications->notifyNewPro($handedOver, $passedBy);
        }

        // XP: claimer gets a bigger slice, passer gets the matched bonus.
        $this->lastXpReward = $this->awardXp->execute(
            $claimer,
            XpSource::ReferralClaimed,
            null,
            ['source_id' => "referral:{$fresh->id}:claim"],
        );

        if (($passer = User::find($fresh->from_user_id)) !== null) {
            $this->awardXp->execute(
                $passer,
                XpSource::ReferralMatched,
                null,
                ['source_id' => "referral:{$fresh->id}:match"],
            );
        }

        return $fresh;
    }
}
