<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Actions\Messaging\RelayOutboundTextAction;
use App\Jobs\SendQuietedCustomerText;
use App\Models\Appointment;
use App\Models\ChatThread;
use App\Models\Company;
use App\Models\DeviceToken;
use App\Models\User;
use App\Notifications\Copy\AppointmentWords;
use App\Notifications\Copy\CustomerLineText;
use App\Support\QuietHours;
use App\Support\Typed;
use Carbon\CarbonInterface;

/**
 * Tells the customer, the pro and the team what happened to a job: by email, in the inbox, by push and by text, each on
 * its own terms. The words are in Copy\.
 */
class AppointmentNotifier
{
    public const string TYPE_NEW_SERVICE = 'new_service';

    public const string TYPE_NEW_SERVICE_BOOKED = 'new_service_booked';

    public const string TYPE_CANCELLED = 'cancelled';

    public const string TYPE_ACCEPTED = 'accepted';

    public const string TYPE_RESCHEDULED = 'rescheduled';

    public const string TYPE_EN_ROUTE = 'en_route';

    public const string TYPE_WORK_STARTED = 'work_started';

    public const string TYPE_WORK_COMPLETE = 'work_complete';

    public const string TYPE_WORK_DECLINED = 'work_declined';

    public const string TYPE_WORK_ACCEPTED = 'work_accepted';

    /** Another pro took the job over. */
    public const string TYPE_PRO_CHANGED = 'pro_changed';

    /** The customer's side of a declined booking: it will not go ahead, and what to do next. */
    public const string TYPE_BOOKING_DECLINED = 'booking_declined';

    /** The team moved the job to another business: the pro who had it hears it is off their schedule. */
    public const string TYPE_MOVED_AWAY = 'moved_away';

    public const string TYPE_DAY_BEFORE_REMINDER = 'day_before_reminder';

    public const string TYPE_HOUR_BEFORE_REMINDER = 'hour_before_reminder';

    public const string TYPE_REVIEW_REMINDER = 'review_reminder';

    public const string TYPE_NEW_CLIENT = 'new_client';

    /**
     * Events about something happening right now, which quiet hours must not hold. A "starts in an hour" reminder
     * delivered at 8am is not a reminder, and a customer whose pro is already on the way needs to know before the van
     * arrives. Everything else (new bookings, cancellations, reschedules, review nudges) can wait for a humane hour.
     *
     * @var list<string>
     */
    public const array TIME_CRITICAL = [
        self::TYPE_HOUR_BEFORE_REMINDER,
        self::TYPE_EN_ROUTE,
        self::TYPE_WORK_STARTED,
        self::TYPE_WORK_COMPLETE,
    ];

    public function notifyStarted(Appointment $appointment): void
    {
        $this->toTheCustomer($appointment, self::TYPE_WORK_STARTED);
    }

    public function notifyComplete(Appointment $appointment): void
    {
        $this->toTheCustomer($appointment, self::TYPE_WORK_COMPLETE);
    }

    /** A booking that will not go ahead: the customer hears it, and so does the pro. */
    public function notifyDeclined(Appointment $appointment): void
    {
        $this->toTheCustomer($appointment, self::TYPE_BOOKING_DECLINED);
        $contractor = $this->getContractorFromAppointment($appointment);
        if ($contractor instanceof User) {
            $this->sendToUser($contractor, self::TYPE_WORK_DECLINED, $appointment);
        }
    }

    /** $except booked it and needs no email about it: the pro who put it on their own calendar. */
    public function notifyNewService(Appointment $appointment, ?User $except = null): void
    {
        $client = $this->customerAccount($appointment);
        if ($client instanceof User) {
            $this->sendToUser($client, self::TYPE_NEW_SERVICE, $appointment);
        } elseif (! $this->bookedInTheConversation($appointment)) {
            $this->textTheCustomer($appointment, self::TYPE_NEW_SERVICE);
        }

        // The pro hears about a booking someone else made: a customer online, or Homie for
        // a customer who texted. One they put on their own calendar is not news to them.
        $contractor = $this->getContractorFromAppointment($appointment);
        $theirOwn = ($contractor?->is($except) === true)
            || ($appointment->isFiledUnderThePro() && ($appointment->created_by_ai !== true || Typed::flag($appointment->getMeta('self_booked'))));
        if ($contractor instanceof User && ! $theirOwn) {
            $this->sendToUser($contractor, self::TYPE_NEW_SERVICE_BOOKED, $appointment);
        }

        // The team dispatches bookings customers make. A job the pro put on their own
        // calendar is theirs to run, and their private customer stays out of the team's inbox.
        if (! $theirOwn) {
            TeamBookingEmail::send($appointment);
        }
    }

    /**
     * Send notification when a service is cancelled (both parties)
     */
    public function notifyCancelled(Appointment $appointment, ?User $except = null): void
    {
        $client = $this->customerAccount($appointment);
        // A customer who called it off by text, or said it didn't happen, was answered in that conversation.
        if (! $client instanceof User && $appointment->cancellation_reason?->saidByTheCustomer() !== true) {
            $this->textTheCustomer($appointment, self::TYPE_CANCELLED);
        } elseif ($client instanceof User && ! $client->is($except)) {
            $this->sendToUser($client, self::TYPE_CANCELLED, $appointment);
        }

        // Notify contractor
        $contractor = $this->getContractorFromAppointment($appointment);
        if ($contractor instanceof User && ! $contractor->is($except)) {
            $this->sendToUser($contractor, self::TYPE_CANCELLED, $appointment);
        }
    }

    /** Another pro took the job over from $passedBy: the customer is told who is coming now, at the same time. */
    public function notifyNewPro(Appointment $appointment, Company $passedBy): void
    {
        // Kept on the job: a text held overnight and a queued email read it later.
        $appointment->setMeta('passed_by', Typed::string($passedBy->name));
        $appointment->deleteMeta('moved_by_team');
        $this->toTheCustomer($appointment, self::TYPE_PRO_CHANGED);
    }

    /**
     * The team moved the job from $from to the business it has now: the customer
     * hears who is coming, the new pro gets the booking, and the pro who had it
     * hears it is off their schedule.
     */
    public function notifyReassigned(Appointment $appointment, Company $from): void
    {
        // Kept on the job: the customer's email and text say who moved it.
        $appointment->setMeta('passed_by', 'Hometown Workforce');
        $appointment->setMeta('moved_by_team', '1');
        $this->toTheCustomer($appointment, self::TYPE_PRO_CHANGED);

        $newPro = $this->getContractorFromAppointment($appointment);
        if ($newPro instanceof User) {
            $this->sendToUser($newPro, self::TYPE_NEW_SERVICE_BOOKED, $appointment);
        }

        $previous = $from->owner;
        if ($previous instanceof User && ! $previous->is($newPro)) {
            $this->sendToUser($previous, self::TYPE_MOVED_AWAY, $appointment);
        }
    }

    public function notifyAccepted(Appointment $appointment): void
    {
        $this->toTheCustomer($appointment, self::TYPE_ACCEPTED);
    }

    /**
     * $byTheCustomer: they moved it themselves, and one who did it by text was
     * answered there. $except: the pro who moved it needs no notice about it.
     */
    public function notifyRescheduled(Appointment $appointment, bool $byTheCustomer = false, ?User $except = null): void
    {
        if (! $byTheCustomer || $this->customerAccount($appointment) instanceof User) {
            $this->toTheCustomer($appointment, self::TYPE_RESCHEDULED);
        }

        $contractor = $this->getContractorFromAppointment($appointment);
        if ($contractor instanceof User && ! $contractor->is($except)) {
            $this->sendToUser($contractor, self::TYPE_RESCHEDULED, $appointment);
        }
    }

    /**
     * Send notification when contractor is en route (30 min away)
     */
    public function notifyEnRoute(Appointment $appointment): void
    {
        $this->toTheCustomer($appointment, self::TYPE_EN_ROUTE);
    }

    /**
     * Send day-before appointment reminder (both parties)
     */
    public function notifyDayBeforeReminder(Appointment $appointment): void
    {
        $this->toTheCustomer($appointment, self::TYPE_DAY_BEFORE_REMINDER);

        // Notify contractor
        $contractor = $this->getContractorFromAppointment($appointment);
        if ($contractor instanceof User) {
            $this->sendToUser($contractor, self::TYPE_DAY_BEFORE_REMINDER, $appointment);
        }
    }

    /**
     * Send hour-before appointment reminder (both parties)
     */
    public function notifyHourBeforeReminder(Appointment $appointment): void
    {
        $this->toTheCustomer($appointment, self::TYPE_HOUR_BEFORE_REMINDER);

        // Notify contractor
        $contractor = $this->getContractorFromAppointment($appointment);
        if ($contractor instanceof User) {
            $this->sendToUser($contractor, self::TYPE_HOUR_BEFORE_REMINDER, $appointment);
        }
    }

    /** Only an account can leave a review, so a customer who booked by text is not asked. */
    public function notifyReviewReminder(Appointment $appointment): void
    {
        $client = $this->customerAccount($appointment);
        if ($client instanceof User) {
            $this->sendToUser($client, self::TYPE_REVIEW_REMINDER, $appointment);
        }
    }

    /**
     * Who hears about each job, for a list at once. `reachable`: a move or a cancellation reaches the customer, through
     * an account that hears from Hometown (a deliverable email, the app, or texts they turned on) or a text conversation
     * with the pro's line they have not turned off. More in docs/internal/audit/AppointmentNotifier.md.
     *
     * @param  iterable<int, Appointment>  $jobs  loaded withWhoItIsFor()
     * @return array<int, array{reachable: bool, has_account: bool, texts_off: bool}> by appointment id
     */
    public function reach(iterable $jobs): array
    {
        $jobs = collect($jobs)->values();
        $accounts = $jobs->map(fn (Appointment $job): ?User => $this->customerAccount($job))->filter();
        $withTheApp = $accounts->isEmpty() ? [] : DeviceToken::query()->whereIn('user_id', $accounts->pluck('id')->unique())->distinct()->pluck('user_id')->all();
        $conversations = CustomerTextThreads::of($jobs->filter(static fn (Appointment $job): bool => $job->isFiledUnderThePro()));

        $reach = [];
        foreach ($jobs as $job) {
            $account = $this->customerAccount($job);
            $hears = $account instanceof User && ($account->hearsByEmail() || in_array($account->id, $withTheApp, true)
                || ($account->sms_notifications === true && Typed::filled($account->phone) !== null));
            $textsOff = ($conversations[$job->id] ?? null)['texts_off'] ?? false;
            $reach[$job->id] = ['reachable' => $hears || (($conversations[$job->id] ?? null) !== null && ! $textsOff), 'has_account' => $hears, 'texts_off' => $textsOff];
        }

        return $reach;
    }

    /** Public so a text held overnight goes out from the queue without being held again. */
    public function textTheCustomerNow(Appointment $appointment, string $type): void
    {
        $thread = CustomerTextThreads::for($appointment, $type);
        // Held overnight, a reminder for a job called off since then says nothing.
        $over = in_array($appointment->status, ['cancelled', 'declined'], true) && ! in_array($type, [self::TYPE_CANCELLED, self::TYPE_BOOKING_DECLINED], true);
        $text = $thread instanceof ChatThread && ! $over ? CustomerLineText::for($type, $appointment, Typed::filled($thread->getMeta('sms_language')) ?? 'en') : null;

        // The conversation shows what the customer got: a text that didn't go out is not in it, and a hand-over whose
        // text failed can still be told.
        if (! $thread instanceof ChatThread || $text === null || resolve(RelayOutboundTextAction::class)->execute($thread, $text) === null) {
            return;
        }

        $thread->messages()->create([
            'role' => 'assistant',
            'content' => $text,
            'metadata' => ['channel' => 'sms', 'appointment_notice' => $type, 'appointment_id' => $appointment->id],
        ]);

        // A job passed to another pro: that was the last word from the line the customer booked on. The job's next
        // texts come from its new pro, or not at all.
        if ($type === self::TYPE_PRO_CHANGED) {
            $appointment->deleteMeta(Appointment::META_HANDED_OVER_TEXTS);
        }
    }

    /** "26 de septiembre a las 2:00 p. m.": a moment as Homie writes it in Spanish. */
    public static function spanishMoment(CarbonInterface $when): string
    {
        return AppointmentWords::spanishMoment($when);
    }

    /** Writes the inbox row alone, for a notice that sends its own email (the automatic cancellation). */
    public function recordInInbox(User $user, string $type, Appointment $appointment): void
    {
        resolve(AppointmentDelivery::class)->inbox($user, $type, $appointment);
    }

    /** Push and text now, for a notice held over quiet hours that the queue delivers once they end. */
    public function deliverNow(User $user, string $type, Appointment $appointment): void
    {
        resolve(AppointmentDelivery::class)->now($user, $type, $appointment);
    }

    protected function getContractorFromAppointment(Appointment $appointment): ?User
    {
        // A company without an owner has nobody to notify.
        return $appointment->company?->owner;
    }

    protected function sendToUser(User $user, string $type, Appointment $appointment): void
    {
        resolve(AppointmentDelivery::class)->toUser($user, $type, $appointment);
    }

    /**
     * The customer's own account. A job filed under the pro has none, and the emails written for a customer never go
     * to the pro who owns the job.
     */
    private function customerAccount(Appointment $appointment): ?User
    {
        return $appointment->isFiledUnderThePro() ? null : $appointment->user;
    }

    /** Their account if they have one; otherwise a text in the conversation they had with the pro's line. */
    private function toTheCustomer(Appointment $appointment, string $type): void
    {
        $client = $this->customerAccount($appointment);
        if ($client instanceof User) {
            $this->sendToUser($client, $type, $appointment);

            return;
        }

        $this->textTheCustomer($appointment, $type);
    }

    /** Homie booked it in that conversation and said so there: a second text would repeat it. */
    private function bookedInTheConversation(Appointment $appointment): bool
    {
        return $appointment->created_by_ai === true
            && ChatThread::query()->where('appointment_id', $appointment->id)->where('origin_type', 'sms')->exists();
    }

    /**
     * A customer with no account hears from the pro's line, in the conversation they had with it, and the pro reads it
     * there too. Only someone who texted that line first and has not texted STOP; at night it waits for the morning.
     */
    private function textTheCustomer(Appointment $appointment, string $type): void
    {
        if (! CustomerTextThreads::for($appointment, $type) instanceof ChatThread || CustomerLineText::for($type, $appointment, 'en') === null) {
            return;
        }

        $hold = in_array($type, self::TIME_CRITICAL, true) ? 0 : QuietHours::holdSecondsForAGuest();
        if ($hold > 0) {
            dispatch(new SendQuietedCustomerText($appointment->id, $type))->delay($hold);

            return;
        }

        $this->textTheCustomerNow($appointment, $type);
    }
}
