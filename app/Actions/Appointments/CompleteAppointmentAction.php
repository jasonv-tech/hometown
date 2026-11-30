<?php

declare(strict_types=1);

namespace App\Actions\Appointments;

use App\Actions\Gamification\AwardXpAction;
use App\Enums\AppointmentStatus;
use App\Enums\XpSource;
use App\Models\Appointment;
use App\Models\ContractorConnection;
use App\Models\User;
use App\Notifications\AppointmentNotifier;

final readonly class CompleteAppointmentAction
{
    public function __construct(
        private AppointmentNotifier $notifications,
        private AwardXpAction $awardXp,
    ) {}

    /**
     * $finalPrice: what the pro charged, when the job had only an estimate. It is
     * saved first, so the customer's "work is done" email gives it.
     */
    public function execute(int $appointmentId, ?float $finalPrice = null): Appointment
    {
        $appointment = Appointment::query()->with(['listing', 'user', 'company', 'package'])->findOrFail($appointmentId);

        if ($finalPrice !== null) {
            $appointment->setFinalPrice($finalPrice);
        } elseif ($appointment->quotesOnlyAnEstimate()) {
            // Done without what the pro charged: the low end of the estimate is not it. The work
            // done leaves the job out and its page asks for the price, as for any job without one.
            $appointment->forceFill(['price' => null])->save();
        }

        $appointment->update(['status' => AppointmentStatus::Completed->value]);
        $this->notifications->notifyComplete($appointment->refresh());

        $contractor = $appointment->company?->owner;
        if ($contractor instanceof User) {
            $this->awardXp->execute(
                $contractor,
                XpSource::JobCompleted,
                null,
                ['source_id' => (string) $appointment->id],
            );

            $this->creditInviterIfFirstJob($contractor);
        }

        return $appointment->refresh();
    }

    /**
     * When the contractor was recruited via a network invite and this is their
     * first completed job, credit the inviter with FriendFirstJob XP.
     */
    private function creditInviterIfFirstJob(User $contractor): void
    {
        $inviteConnection = ContractorConnection::query()->where('invitee_user_id', $contractor->id)->whereNull('first_job_credited_at')->first();
        $inviter = $inviteConnection instanceof ContractorConnection ? User::query()->find($inviteConnection->user_id) : null;
        if (! $inviteConnection instanceof ContractorConnection || ! $inviter instanceof User) {
            return;
        }

        $this->awardXp->execute(
            $inviter,
            XpSource::FriendFirstJob,
            null,
            ['source_id' => "invite:{$inviteConnection->id}:first-job"],
        );

        $inviteConnection->first_job_credited_at = now();
        $inviteConnection->save();
    }
}
