<?php

declare(strict_types=1);

namespace App\Notifications\Copy;

use App\Models\Appointment;
use App\Models\User;
use App\Notifications\AppointmentNotifier as Notice;
use App\Support\Timezone;
use App\Support\Typed;

/**
 * The title and body of an appointment push. The pro reads which job and whose; the customer reads their own
 * appointment. The arms match the notice constants, not literals: a literal that drifts mutes the push into the default.
 */
final readonly class AppointmentPushCopy
{
    /** The notices that announce the job and when it is, with the words used when it has no service. */
    private const array ANNOUNCED = [
        Notice::TYPE_NEW_SERVICE_BOOKED => ['New job booked', 'New job scheduled. '],
        Notice::TYPE_NEW_SERVICE => ['New appointment', 'Appointment scheduled. '],
        Notice::TYPE_HOUR_BEFORE_REMINDER => ['Starting in about an hour', 'Your job starts soon. '],
        Notice::TYPE_DAY_BEFORE_REMINDER => ['Tomorrow', 'Your appointment is tomorrow. '],
    ];

    private function __construct(
        private Appointment $appointment,
        private string $service,
        private string $when,
        private bool $forThePro,
    ) {}

    /** @return array{0: string, 1: string} */
    public static function for(string $type, Appointment $appointment, User $user): array
    {
        $proId = $appointment->company?->owner_id;
        $copy = new self(
            $appointment,
            trim(Typed::string($appointment->display_service_title)),
            $appointment->scheduled_at?->copy()->setTimezone(Timezone::BUSINESS)->format('D, M j \a\t g:i A') ?? '',
            $proId !== null && $user->id === $proId,
        );

        return $copy->announced($type) ?? $copy->changed($type) ?? $copy->progress($type);
    }

    /** @return array{0: string, 1: string}|null */
    private function announced(string $type): ?array
    {
        $words = self::ANNOUNCED[$type] ?? null;
        if ($words === null) {
            return null;
        }

        return [$words[0], trim(($this->service !== '' ? $this->service.($this->when !== '' ? ' on ' : '') : $words[1]).$this->when)];
    }

    /** @return array{0: string, 1: string}|null */
    private function changed(string $type): ?array
    {
        $on = $this->when !== '' ? " on {$this->when}" : '';
        $job = $this->job();
        $theirs = $this->service !== '' ? "Your {$this->service} appointment" : 'Your appointment';

        return match ($type) {
            Notice::TYPE_CANCELLED => $this->cancelled($job, $on),
            Notice::TYPE_RESCHEDULED => $this->forThePro
                ? ['Job moved', $this->when !== '' ? "{$job} is now {$this->when}." : "{$job} was moved."]
                : ['Appointment moved', $this->when !== '' ? "{$theirs} is now {$this->when}." : "{$theirs} was moved."],
            Notice::TYPE_ACCEPTED => ['Appointment confirmed', "{$theirs}{$on} is confirmed."],
            Notice::TYPE_PRO_CHANGED => ['A new pro for your appointment', ($this->appointment->company->name ?? 'Another pro').' is taking your '.($this->service !== '' ? $this->service : 'appointment').', same time'.($this->when !== '' ? ": {$this->when}." : '.')],
            // Only the Hometown team declines a booking, and the push goes to the pro whose schedule it leaves.
            Notice::TYPE_WORK_DECLINED => ['Booking declined', 'Our team declined '.($this->service !== '' ? $job : lcfirst($job)).', so it is off your schedule.'],
            Notice::TYPE_BOOKING_DECLINED => ['Appointment not going ahead', "{$theirs}{$on} won't go ahead."],
            Notice::TYPE_MOVED_AWAY => ['Job moved to another pro', "{$job}{$on} is off your schedule."],
            default => null,
        };
    }

    /** @return array{0: string, 1: string} */
    private function progress(string $type): array
    {
        $service = $this->service;

        return match ($type) {
            Notice::TYPE_REVIEW_REMINDER => ['How did it go?', 'Tap to leave a review for your recent appointment.'],
            Notice::TYPE_EN_ROUTE => ['On the way', 'Your pro is heading to you now.'],
            Notice::TYPE_WORK_STARTED => ['Work started', $service !== '' ? "{$service} is under way." : 'Your job is under way.'],
            Notice::TYPE_WORK_COMPLETE => ['Work complete', $service !== '' ? "{$service} is done." : 'Your job is done.'],
            // As its email says it: the customer approved the work.
            Notice::TYPE_WORK_ACCEPTED => ['Work approved', $service !== '' ? "The customer approved your work on {$service}." : 'The customer approved your work.'],
            Notice::TYPE_NEW_CLIENT => ['New booking', $service !== '' ? "A new customer booked {$service}." : 'A new customer booked you.'],
            default => ['Appointment update', trim("There's an update on your appointment. {$this->when}")],
        };
    }

    /** @return array{0: string, 1: string} */
    private function cancelled(string $job, string $on): array
    {
        return match (true) {
            $this->forThePro && $this->appointment->didNotHappen() => ['Off your schedule', "{$job}{$on} didn't happen, so it's off your schedule."],
            $this->forThePro => ['Job cancelled', "{$job}{$on} was cancelled."],
            $this->appointment->didNotHappen() => ['Visit taken off the calendar', $this->appointment->cancelledForTheCustomer($this->when)],
            default => ['Appointment cancelled', $this->appointment->cancelledForTheCustomer($this->when)],
        };
    }

    /** "Gate repair for Maria Lopez", or "The job" when it has no service. */
    private function job(): string
    {
        $customer = Typed::filled($this->appointment->customerLabel());

        return ($this->service !== '' ? $this->service : 'The job').($customer !== null ? " for {$customer}" : '');
    }
}
