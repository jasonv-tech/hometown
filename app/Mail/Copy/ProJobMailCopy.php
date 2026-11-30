<?php

declare(strict_types=1);

namespace App\Mail\Copy;

use App\Enums\CancellationReason;
use App\Models\Appointment;
use App\Support\Contact;
use App\Support\EmailDate;
use App\Support\Typed;

/** What the owner of the booked business reads about a job: the subject, the headline and the lead. */
final readonly class ProJobMailCopy
{
    public function __construct(private Appointment $appointment, private string $type, private string $customer) {}

    public function subject(): string
    {
        $tag = $this->appointment->isQaTest() ? '[TEST] ' : '';
        $service = $this->titleOr('a job');
        // The day and the time as every email writes them (App\Support\EmailDate).
        $when = $this->appointment->scheduled_at;

        return $tag.match ($this->type) {
            'cancelled' => ($this->appointment->didNotHappen() ? 'Off your schedule' : 'Cancelled').": {$service} for {$this->customer}".($when !== null ? ' on '.EmailDate::day($when) : ''),
            'rescheduled' => "Moved: {$service} for {$this->customer}".($when !== null ? ' is now '.EmailDate::at($when) : ''),
            'day_before_reminder' => "Tomorrow: {$service} for {$this->customer}".($when !== null ? ' at '.EmailDate::time($when) : ''),
            'hour_before_reminder' => "In about an hour: {$service} for {$this->customer}",
            'moved_away' => "Moved to another pro: {$service} for {$this->customer}",
            default => "New booking: {$service} for {$this->customer}".($when !== null ? ', '.EmailDate::at($when) : ''),
        };
    }

    /** @return array{headline: string, lead: string} */
    public function wording(): array
    {
        return match ($this->type) {
            'cancelled' => [
                'headline' => $this->appointment->didNotHappen() ? 'A visit was taken off your schedule' : 'A job was cancelled',
                // Typographic apostrophes, as the customer's version has them.
                'lead' => str_replace("'", '’', $this->cancellationLead()),
            ],
            'rescheduled' => ['headline' => 'A job moved', 'lead' => "{$this->customer}’s {$this->titleOr('job')} has a new time. The details are below."],
            'day_before_reminder' => ['headline' => 'You have a job tomorrow', 'lead' => "{$this->titleOr('A job')} for {$this->customer}.".$this->whatIsBelow()],
            'moved_away' => [
                'headline' => 'A job moved to another pro',
                'lead' => 'Our team moved '.$this->theJob()." for {$this->customer} to another pro. It is off your schedule, and the time is open again. Questions? Call us at ".Contact::PHONE.'.',
            ],
            'hour_before_reminder' => ['headline' => 'Your next job starts in about an hour', 'lead' => "{$this->titleOr('A job')} for {$this->customer}.".$this->whatIsBelow()],
            default => ['headline' => 'You have a new booking', 'lead' => $this->newBookingLead()],
        };
    }

    /** The customer's phone for the pro. A job filed under the pro has the pro as its account, and their phone is not the customer's. */
    public function customerPhone(): ?string
    {
        return Typed::filled($this->appointment->contact_phone)
            ?? ($this->appointment->isFiledUnderThePro() ? $this->appointment->customer?->phone_e164 : $this->appointment->user?->phone);
    }

    private function newBookingLead(): string
    {
        $reach = ($this->customerPhone() ?? '') !== ''
            ? 'Call or text them to introduce yourself and confirm the details.'
            : 'Open the job to message them, introduce yourself and confirm the details.';

        return "{$this->customer} booked {$this->titleOr('a job')} with you. {$reach}".($this->appointment->lacksAStreet() ? ' There’s no street address yet: ask them for it.' : '');
    }

    /** Who called the job off, as far as the record says, so the pro is not left guessing. */
    private function cancellationLead(): string
    {
        $job = $this->theJob();
        $visit = Typed::filled($this->appointment->display_service_title) !== null ? "the {$this->appointment->display_service_title} visit" : 'the visit';
        // An hour that has passed is not open again: the customer can still cancel on the day, after it.
        $open = $this->appointment->scheduled_at?->isFuture() ?? false;
        $off = $open ? 'It is off your schedule, and the time is open again.' : 'It is off your schedule.';

        return match ($this->appointment->cancellation_reason) {
            CancellationReason::CustomerCancelled => "{$this->customer} cancelled {$job}. {$off}",
            CancellationReason::CustomerSaysItDidNotHappen => "{$this->customer} told us {$visit} didn't happen, so it is off your schedule. If it did happen, call us at ".Contact::PHONE.' so we can record it.',
            CancellationReason::AccountDeleted => "{$this->customer} deleted their account, so {$job} is off your schedule.",
            CancellationReason::TeamCancelled => "Our team cancelled {$job} for {$this->customer}. {$off} Questions? Call us at ".Contact::PHONE.'.',
            // Said as what the team did: "didn't happen" and "if it did happen" read as one breath.
            CancellationReason::TeamSaysItDidNotHappen => 'Our team marked '.$visit." for {$this->customer} as not done, so it is off your schedule. If the work was done, call us at ".Contact::PHONE.' so we can record it.',
            default => ucfirst($job)." for {$this->customer} is off your schedule.".($open ? ' The time is open again.' : ''),
        };
    }

    /** What the pro finds below the lead for reaching the customer; nothing when there is nothing. */
    private function whatIsBelow(): string
    {
        $noStreet = $this->appointment->lacksAStreet();
        $phone = ($this->customerPhone() ?? '') !== '';
        $below = match (true) {
            ! $noStreet && $phone => ' Their address and phone are below.',
            $phone => ' Their phone is below.',
            ! $noStreet => ' The address is below.',
            default => '',
        };

        return $below.($noStreet ? ' There’s no street address yet: ask them for it.' : '');
    }

    /** "the Gate repair job", or "the job" with no title: never "the the job job". */
    private function theJob(): string
    {
        $title = Typed::filled($this->appointment->display_service_title);

        return $title !== null ? "the {$title} job" : 'the job';
    }

    /** The job's title, or words that read in its place: "Maria’s job", "A job for Maria". */
    private function titleOr(string $words): string
    {
        return Typed::filled($this->appointment->display_service_title) ?? $words;
    }
}
