<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\CancellationReason;
use App\Mail\AppointmentAutoCancelledMail;
use App\Mail\AppointmentStaleWarningMail;
use App\Models\Appointment;
use App\Models\ChatThread;
use App\Models\User;
use App\Notifications\AppointmentNotifier;
use App\Observers\AppointmentObserver;
use App\Support\Typed;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Daily stale-appointment follow-up. - Day 1 overdue (24-48h): send warning #1 to the contractor (queued email). - Day
 * 2 overdue (48h+): send warning #2. - Two days before the cutoff: warning #3, the last one. More in
 * docs/internal/audit/AutoCompleteAppointments.md.
 */
class AutoCompleteAppointments extends Command
{
    protected $signature = 'appointments:autocheck {--cancel-after-hours= : Hours overdue before auto-cancelling; defaults to config(offer.stale_job_hours)}';

    protected $description = 'Stale appointment follow-up: day 1/2 warnings, day 3+ auto-cancel';

    public function handle(): int
    {
        $now = Date::now();
        $cutoff24h = $now->copy()->subHours(24);

        // Two weeks unless set: jobs with return visits run long, and a job
        // closed early is taken from the pro who is still doing it.
        $cancelAfter = (int) ((Typed::filled($this->option('cancel-after-hours')) ?? config('offer.stale_job_hours', 336)));
        $cancelCutoff = $now->copy()->subHours($cancelAfter);

        $stale = Appointment::query()
            // Confirmed or under way: a moved job left open is as stale as any other.
            ->whereIn('status', ['scheduled', 'rescheduled', ...Appointment::UNDER_WAY])
            ->where('scheduled_at', '<', $cutoff24h)
            ->whereNotNull('company_id')
            ->with(['user:id,first_name,last_name,email,email_notifications', 'listing:id,title', 'company:id,name,owner_id'])
            ->get();

        $outcomes = $stale->map(fn (Appointment $appt): ?string => $this->followUp($appt, $now, $cancelAfter, $cancelCutoff));
        $warnedCount = $outcomes->filter(static fn (?string $o): bool => $o === 'warned')->count();
        $cancelledCount = $outcomes->filter(static fn (?string $o): bool => $o === 'cancelled')->count();

        Log::info('[stale-followup] sweep complete', [
            'inspected' => $stale->count(),
            'warned' => $warnedCount,
            'auto_cancelled' => $cancelledCount,
        ]);

        $this->info("Inspected {$stale->count()} stale; warned {$warnedCount}; cancelled {$cancelledCount}.");

        return Command::SUCCESS;
    }

    /**
     * Sends the next warning and records it.
     *
     * @param  int<24, max>  $hoursOverdue
     * @return 'warned'
     */
    private function sendTheNextWarning(Appointment $appt, int $cancelAfter, int $hoursOverdue, ?User $contractor, Carbon $now): string
    {
        $warningNumber = $appt->stale_warnings_sent + 1;
        // Past the window, the cancel waits for the third warning and a day more.
        $daysUntilCancel = max(1, intdiv($cancelAfter, 24) - intdiv($hoursOverdue, 24), 4 - $warningNumber);
        if ($contractor instanceof User && $contractor->email !== '') {
            $this->sendWarning($appt, $contractor, $warningNumber, $hoursOverdue, $daysUntilCancel);
        }

        DB::table('appointments')->where('id', $appt->id)->update([
            'stale_warnings_sent' => $warningNumber,
            'stale_warning_last_at' => $now,
        ]);

        return 'warned';
    }

    /**
     * One stale job: cancelled once past the window and warned three times, the last a day ago (23 hours, as the
     * daily run does not start at the same second), or warned again, never twice within 23 hours.
     *
     * @return 'cancelled'|'warned'|null
     */
    private function followUp(Appointment $appt, Carbon $now, int $cancelAfter, Carbon $cancelCutoff): ?string
    {
        $at = $appt->scheduled_at;
        $hoursOverdue = $at === null ? 0 : (int) ($now->diffInHours($at, false) * -1);
        if ($hoursOverdue < 24) {
            return null;
        }

        $contractor = User::query()->find(Typed::int($appt->company?->owner_id));
        $lastWarn = $appt->stale_warning_last_at;
        $warnedADayAgo = $lastWarn !== null && Date::parse($lastWarn)->lte($now->copy()->subHours(23));
        if ($at < $cancelCutoff && $appt->stale_warnings_sent >= 3 && $warnedADayAgo) {
            $this->cancelAppointment($appt, $contractor);

            return 'cancelled';
        }

        $targetWarnings = match (true) {
            $hoursOverdue >= $cancelAfter - 48 => 3,
            $hoursOverdue >= 48 => 2,
            default => 1,
        };
        if (($lastWarn !== null && ! $warnedADayAgo) || $appt->stale_warnings_sent >= $targetWarnings) {
            return null;
        }

        return $this->sendTheNextWarning($appt, $cancelAfter, $hoursOverdue, $contractor, $now);
    }

    private function sendWarning(Appointment $appt, User $contractor, int $warningNumber, int $hoursOverdue, int $daysUntilCancel): void
    {
        try {
            Mail::to($contractor->email)->send(new AppointmentStaleWarningMail(
                appointment: $appt,
                contractor: $contractor,
                warningNumber: $warningNumber,
                hoursOverdue: $hoursOverdue,
                daysUntilCancel: $daysUntilCancel,
            ));
        } catch (Throwable $throwable) {
            Log::error('[stale-followup] failed to send warning email', [
                'appointment_id' => $appt->id,
                'contractor_id' => $contractor->id,
                'warning_number' => $warningNumber,
                'error' => $throwable->getMessage(),
            ]);
        }
    }

    private function cancelAppointment(Appointment $appt, ?User $contractor): void
    {
        DB::table('appointments')->where('id', $appt->id)->update([
            'status' => 'cancelled',
            'cancellation_reason' => CancellationReason::LeftOpen->value,
            'updated_at' => now(),
        ]);
        // Written past the model, so its observer did not run: the customer's stage follows here.
        if (($appt->customer_id ?? 0) !== 0) {
            resolve(AppointmentObserver::class)->settle((int) $appt->customer_id);
        }

        // Stop the assistant on the way out. Otherwise it keeps answering on a thread whose appointment the server had
        // already cancelled, and with the window now two weeks rather than three days, that is two weeks of a bot
        // discussing a booking that is gone, on real Telnyx and OpenAI spend.
        ChatThread::where('appointment_id', $appt->id)
            ->update(['is_ai_active' => false]);

        $this->tellBothSides($appt, $contractor);

        Log::warning('[stale-followup] appointment auto-cancelled', [
            'appointment_id' => $appt->id,
            'scheduled_at' => $appt->scheduled_at?->toIso8601String(),
            'company_id' => $appt->company_id,
            'client_id' => $appt->user_id,
        ]);
    }

    /** The customer and the pro hear the job was called off, in the inbox and by email. */
    private function tellBothSides(Appointment $appt, ?User $contractor): void
    {
        // A job filed under the pro has the pro as its account: they get their own email below.
        $client = $appt->isFiledUnderThePro() ? null : $appt->user;
        // The bell says it too, in the words of each side, beside the email that explains it.
        $cancelled = $appt->fresh() ?? $appt;
        $inbox = resolve(AppointmentNotifier::class);
        foreach (array_filter([$client, $contractor]) as $reader) {
            $inbox->recordInInbox($reader, AppointmentNotifier::TYPE_CANCELLED, $cancelled);
        }

        // Someone who turned email off, or whose address bounces, has the bell.
        if ($client?->hearsByEmail() === true) {
            try {
                Mail::to($client->email)->send(new AppointmentAutoCancelledMail(
                    appointment: $appt,
                    recipient: $client,
                    audience: 'client',
                ));
            } catch (Throwable $e) {
                Log::error('[stale-followup] failed to send client cancellation email', [
                    'appointment_id' => $appt->id,
                    'client_id' => $client->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if ($contractor?->hearsByEmail() === true) {
            try {
                Mail::to($contractor->email)->send(new AppointmentAutoCancelledMail(
                    appointment: $appt,
                    recipient: $contractor,
                    audience: 'contractor',
                ));
            } catch (Throwable $e) {
                Log::error('[stale-followup] failed to send contractor cancellation email', [
                    'appointment_id' => $appt->id,
                    'contractor_id' => $contractor->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
