<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Appointment;
use App\Models\User;
use App\Notifications\AppointmentNotifier;
use App\Support\Timezone;
use Exception;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Log;

class SendAppointmentReminders implements ShouldQueue
{
    use Queueable;

    /**
     * @param  string  $reminderType  Type of reminder: 'day_before', 'hour_before', 'review_reminder'
     */
    public function __construct(public string $reminderType = 'day_before')
    {
        // Its own queue, NOT 'ai'. This sweep scans every upcoming appointment and sends mail + SMS + a push per device
        // inline; on the single-process 'ai' worker it stood in front of live customer replies every 15 minutes.
        // Reminders can wait a minute, a texting customer can't.
        $this->onQueue('notifications');
    }

    public function handle(AppointmentNotifier $notificationService): void
    {
        Log::info("Running appointment reminders job: {$this->reminderType}");

        match ($this->reminderType) {
            'day_before' => $this->sendDayBeforeReminders($notificationService),
            'hour_before' => $this->sendHourBeforeReminders($notificationService),
            'review_reminder' => $this->sendReviewReminders($notificationService),
            'morning_agenda' => $this->sendMorningAgenda(),
            default => Log::warning("Unknown reminder type: {$this->reminderType}"),
        };
    }

    /**
     * One push per contractor at the start of THEIR day: how many jobs today and when the first one starts. This runs at
     * 07:00 UTC, 2am in Mississippi, so each push waits for the pro's own morning. More in
     * docs/internal/audit/SendAppointmentReminders.md.
     */
    protected function sendMorningAgenda(): void
    {
        $tz = Timezone::BUSINESS;
        $owners = Appointment::with('company.owner')
            ->excludeQa()
            ->whereBetween('scheduled_at', [
                today()->utc(),
                now($tz)->endOfDay()->utc(),
            ])
            ->whereNotIn('status', SendMorningAgenda::NOT_HAPPENING)
            ->get()
            ->map(fn (Appointment $a): ?User => $a->company?->owner)
            ->filter()
            ->unique('id');

        foreach ($owners as $owner) {
            dispatch(new SendMorningAgenda($owner->id, now($tz)->toDateString()))
                ->onQueue('notifications')
                ->delay($owner->dayStartsAt());
        }

        Log::info('Morning agenda pushes planned: '.$owners->count());
    }

    /**
     * Send reminders for appointments scheduled tomorrow (in user's timezone)
     */
    protected function sendDayBeforeReminders(AppointmentNotifier $notificationService): void
    {
        // Get all scheduled appointments with their users
        $appointments = Appointment::with(['listing', 'company.owner', 'user'])
            ->where('status', 'scheduled')
            ->whereNull('reminder_day_sent_at')
            ->get();

        $sentCount = 0;

        foreach ($appointments as $appointment) {
            try {
                // Check if appointment is tomorrow in the USER's timezone
                if ($appointment->scheduled_at !== null && Timezone::isTomorrowIn($appointment->scheduled_at, $appointment->user?->timezone)) {
                    $notificationService->notifyDayBeforeReminder($appointment);
                    $appointment->reminder_day_sent_at = now();
                    $appointment->save();
                    $sentCount++;
                    Log::info("Day-before reminder sent for appointment #{$appointment->id}", [
                        'user_tz' => $appointment->user?->timezone,
                        'scheduled_at' => $appointment->scheduled_at,
                    ]);
                }
            } catch (Exception $e) {
                Log::error("Failed to send day-before reminder for appointment #{$appointment->id}: ".$e->getMessage());
            }
        }

        Log::info("Processed day-before reminders: sent {$sentCount} out of {$appointments->count()} appointments");
    }

    /**
     * Send reminders for appointments happening in ~1 hour (in user's timezone)
     */
    protected function sendHourBeforeReminders(AppointmentNotifier $notificationService): void
    {
        // Get all scheduled appointments with their users
        $appointments = Appointment::with(['listing', 'company.owner', 'user'])
            ->where('status', 'scheduled')
            ->whereNull('reminder_hour_sent_at')
            ->get();

        $sentCount = 0;

        foreach ($appointments as $appointment) {
            try {
                // Check if appointment is within the next hour in the USER's timezone
                if ($appointment->scheduled_at !== null && Timezone::isWithinTheNextHour($appointment->scheduled_at)) {
                    $notificationService->notifyHourBeforeReminder($appointment);
                    $appointment->reminder_hour_sent_at = now();
                    $appointment->save();
                    $sentCount++;
                    Log::info("Hour-before reminder sent for appointment #{$appointment->id}", [
                        'user_tz' => $appointment->user?->timezone,
                        'scheduled_at' => $appointment->scheduled_at,
                    ]);
                }
            } catch (Exception $e) {
                Log::error("Failed to send hour-before reminder for appointment #{$appointment->id}: ".$e->getMessage());
            }
        }

        Log::info("Processed hour-before reminders: sent {$sentCount} out of {$appointments->count()} appointments");
    }

    /**
     * Send review reminders for completed appointments without reviews
     */
    protected function sendReviewReminders(AppointmentNotifier $notificationService): void
    {
        $oneDayAgo = Date::now()->subDay();
        $twoDaysAgo = Date::now()->subDays(2);

        $appointments = Appointment::with(['listing', 'company.owner', 'user'])
            ->where('status', 'completed')
            ->whereNull('rating')
            ->whereBetween('updated_at', [$twoDaysAgo, $oneDayAgo])
            ->whereNull('review_reminder_sent_at')
            ->get();

        Log::info("Found {$appointments->count()} appointments for review reminders");

        foreach ($appointments as $appointment) {
            try {
                $notificationService->notifyReviewReminder($appointment);
                $appointment->review_reminder_sent_at = now();
                $appointment->save();
                Log::info("Review reminder sent for appointment #{$appointment->id}");
            } catch (Exception $e) {
                Log::error("Failed to send review reminder for appointment #{$appointment->id}: ".$e->getMessage());
            }
        }
    }
}
