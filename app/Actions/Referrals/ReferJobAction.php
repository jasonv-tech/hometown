<?php

declare(strict_types=1);

namespace App\Actions\Referrals;

use App\Mail\JobReferralReceivedMail;
use App\Models\Appointment;
use App\Models\JobReferral;
use App\Models\User;
use App\Support\TeamInbox;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * A pro hands a job they cannot take to another pro, who has three days to answer, or with no pro to the team, who
 * place it by hand. That hand-off never runs out: one that lapsed over a weekend left the job on the calendar of the
 * pro who had said they could not do it. More in docs/internal/audit/ReferJobAction.md.
 */
final readonly class ReferJobAction
{
    /** The referral, or null when the job already has one open. */
    public function execute(User $from, Appointment $job, ?User $to, ?string $reason, int $commissionBps = 0): ?JobReferral
    {
        if (JobReferral::isOpenFor($job->id)) {
            return null;
        }

        $referral = JobReferral::query()->create([
            'appointment_id' => $job->id,
            'from_user_id' => $from->id,
            'to_user_id' => $to?->id,
            'status' => JobReferral::STATUS_OPEN,
            'reason' => $reason,
            'commission_bps' => $to instanceof User ? $commissionBps : 0,
            'expires_at' => $to instanceof User ? Date::now()->addDays(3) : null,
        ]);

        $to instanceof User ? $this->tellThePro($referral, $to) : $this->tellTheTeam($referral, $from, $job);

        return $referral;
    }

    private function tellThePro(JobReferral $referral, User $to): void
    {
        try {
            if ($to->email !== '') {
                Mail::to($to->email)->queue(new JobReferralReceivedMail($referral));
            }
        } catch (Throwable $throwable) {
            Log::warning('JobReferral notify failed: '.$throwable->getMessage());
        }
    }

    private function tellTheTeam(JobReferral $referral, User $from, Appointment $job): void
    {
        $title = $job->service_title !== null && $job->service_title !== '' ? $job->service_title : 'Untitled';
        $body = implode("\n", [
            'A pro needs this job placed by hand.',
            '',
            'Job: '.$title,
            'When: '.($job->scheduled_at?->format('D M j, g:i A') ?? 'no time set'),
            'Where: '.($job->service_address !== null && $job->service_address !== '' ? $job->service_address : 'no address'),
            'From: '.trim($from->first_name.' '.$from->last_name).' <'.$from->email.'>',
            'Reason: '.($referral->reason ?? 'not given'),
            '',
            'Referral #'.$referral->id.' for appointment #'.$job->id.'.',
        ]);

        try {
            foreach (TeamInbox::addresses() as $address) {
                Mail::raw($body, static fn (Message $mail): Message => $mail->to($address)->subject('Job needs placing: '.$title));
            }
        } catch (Throwable $throwable) {
            Log::error('[JobReferral] staff hand-off created but the team was not emailed', ['referral_id' => $referral->id, 'error' => $throwable->getMessage()]);
        }
    }
}
