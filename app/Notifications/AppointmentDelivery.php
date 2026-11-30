<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Jobs\SendQuietedAppointmentNotification;
use App\Mail\AppointmentNotificationMail;
use App\Models\Appointment;
use App\Models\DeviceToken;
use App\Models\Notification;
use App\Models\User;
use App\Notifications\Copy\AppointmentPushCopy;
use App\Notifications\Copy\AppointmentTextCopy;
use App\Services\Telnyx\TelnyxService;
use App\Support\Typed;
use Exception;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** How one person hears about their job: the inbox row, the email, and the push and the text, which keep quiet hours. */
final class AppointmentDelivery
{
    /**
     * The portal's bell and the app's inbox list what happened to the job, so a customer with texts off still finds it
     * there. The push goes out on its own terms, so the row is written without the observer's push. Public for a
     * notice that sends its own email (the automatic cancellation).
     */
    public function inbox(User $user, string $type, Appointment $appointment): void
    {
        try {
            Notification::withoutEvents(static fn (): Notification => Notification::query()->create([
                'sender_id' => null,
                'receiver_id' => $user->id,
                'notifiable_type' => Appointment::class,
                'notifiable_id' => $appointment->id,
                'type' => 'appointment',
                'event' => $type,
                'message' => AppointmentTextCopy::inboxLine($type, $appointment, $user),
                'is_read' => false,
                'sent_at' => Date::now(),
            ]));
        } catch (Throwable $throwable) {
            Log::warning('[AppointmentNotification] inbox row failed: '.$throwable->getMessage());
        }
    }

    /**
     * Push and text with no quiet-hours check, for a held notification that {@see SendQuietedAppointmentNotification}
     * delivers once the window opens, without deferring it a second time.
     */
    public function now(User $user, string $type, Appointment $appointment): void
    {
        // A text when they turned texts on and have a phone; a push too, best effort, so it never breaks the reminder.
        $phone = Typed::filled($user->phone);
        if ($user->sms_notifications === true && $phone !== null) {
            $this->sendText($user, $phone, $type, $appointment);
        }

        $this->sendPush($user, $type, $appointment);
    }

    /**
     * The inbox row, an email by the rule the pro's pages read to say who is told (reach), and the push and text. Those
     * two respect the receiver's overnight quiet hours unless the event is happening now; email does not wake anyone.
     */
    public function toUser(User $user, string $type, Appointment $appointment): void
    {
        $this->inbox($user, $type, $appointment);
        if ($user->hearsByEmail()) {
            $this->sendEmail($user, $type, $appointment);
        }

        $hold = in_array($type, AppointmentNotifier::TIME_CRITICAL, true) ? 0 : $user->quietHoldSeconds();
        if ($hold > 0) {
            dispatch(new SendQuietedAppointmentNotification($user->id, $appointment->id, $type))->delay($hold);

            return;
        }

        $this->now($user, $type, $appointment);
    }

    private function sendPush(User $user, string $type, Appointment $appointment): void
    {
        try {
            $tokens = DeviceToken::tokensOf($user->id);
            if ($tokens === []) {
                return;
            }

            [$title, $body] = AppointmentPushCopy::for($type, $appointment, $user);
            resolve(PushNotifier::class)->send($tokens, $title, $body, ['type' => 'appointment', 'appointment_id' => (string) $appointment->id]);
        } catch (Throwable $throwable) {
            Log::warning('[AppointmentNotification] push failed: '.$throwable->getMessage());
        }
    }

    private function sendEmail(User $user, string $type, Appointment $appointment): void
    {
        $context = ['type' => $type, 'user_id' => $user->id, 'appointment_id' => $appointment->id];
        try {
            Mail::to($user->email)->send(new AppointmentNotificationMail($type, $appointment, $user));
            Log::info('Appointment email notification sent', $context);
        } catch (Exception $exception) {
            Log::error('Appointment email notification failed', [...$context, 'error' => $exception->getMessage()]);
        }
    }

    /** The text from Hometown Workforce's own number. */
    private function sendText(User $user, string $phone, string $type, Appointment $appointment): void
    {
        $context = ['type' => $type, 'user_id' => $user->id, 'appointment_id' => $appointment->id];
        try {
            resolve(TelnyxService::class)->send($phone, AppointmentTextCopy::text($type, $appointment, $user));
            Log::info('Appointment SMS notification sent', $context);
        } catch (Exception $exception) {
            Log::error('Appointment SMS notification failed', [...$context, 'error' => $exception->getMessage()]);
        }
    }
}
