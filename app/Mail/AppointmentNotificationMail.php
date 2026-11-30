<?php

declare(strict_types=1);

namespace App\Mail;

use App\Enums\CancellationReason;
use App\Mail\Copy\ProJobMailCopy;
use App\Models\Appointment;
use App\Models\User;
use App\Support\Phone;
use App\Support\TeamInbox;
use App\Support\Timezone;
use App\Support\Typed;
use Carbon\CarbonInterface;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Log;
use Throwable;

class AppointmentNotificationMail extends QueuedMail
{
    /** "550 5.7.1": the server refused the address for good, not for now. */
    private const string PERMANENT_BOUNCE = '/\b5\d{2}\b\s+5\.\d\.\d/';

    /** The events the pro hears about too, each with its own wording for them. */
    private const array PRO_TYPES = ['new_service_booked', 'new_client', 'cancelled', 'rescheduled', 'day_before_reminder', 'hour_before_reminder', 'moved_away'];

    /**
     * The customer and the business by name as they were when this happened. The
     * email is sent later, from the queue, and by then an account being deleted
     * is gone, with its name.
     */
    private readonly string $customerLabel;

    private readonly string $companyLabel;

    public function __construct(public string $type, public Appointment $appointment, public User $user)
    {
        $this->customerLabel = $this->appointment->customerLabel() ?? 'Your customer';
        $this->companyLabel = $this->appointment->businessName();
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: $this->replyAddresses(),
            subject: $this->forPro() ? $this->proCopy()->subject() : $this->getSubject(),
        );
    }

    public function content(): Content
    {
        if ($this->forPro()) {
            return $this->proContent();
        }

        return $this->customerContent(
            with: [
                'appointment' => $this->appointment,
                'user' => $this->user,
                'type' => $this->type,
                // Lowercase when it is only the word, so "Your service appointment" reads as a sentence.
                'serviceName' => Typed::filled($this->appointment->display_service_title) ?? $this->appointment->package->title ?? 'service',
                'companyName' => $this->companyLabel,
                'customerName' => $this->customerLabel,
                // The copy says "reply to this email" only when the reply lands with the pro, not with the Hometown team.
                'replyReachesPro' => ! $this->repliesReachUs() && $this->replyAddresses() !== [],
                'offTheCalendar' => $this->didNotHappen(),
                'scheduledAt' => $this->appointment->scheduled_at?->copy()->setTimezone(Timezone::BUSINESS),
                'price' => $this->appointment->price ?? 0,
                'priceMin' => $this->appointment->price_min ?? 0,
                'priceMax' => $this->appointment->price_max ?? 0,
                'priceRange' => $this->appointment->price_range ?? null,
                'displayPrice' => $this->appointment->display_price ?? '$0',
                // What the pro charged, given when they finished: the whole bill, so no note about materials.
                'priceIsFinal' => $this->appointment->priceIsFinal(),
                'contractorInfo' => $this->getContractorInfo(),
                'happenedAt' => $this->happenedAt(),
                'passedBy' => $this->type === 'pro_changed' ? (Typed::filled($this->appointment->getMeta('passed_by')) ?? 'Your pro') : null,
                // The team moved it, not the pro who had it.
                'movedByTheTeam' => $this->type === 'pro_changed' && Typed::flag($this->appointment->getMeta('moved_by_team')),
                'cancellationLead' => str_replace("'", '’', $this->appointment->cancelledForTheCustomer()),
                // A ZIP or a town is not somewhere to go: the booking and the reminder ask for the street.
                'noStreet' => $this->appointment->lacksAStreet(),
                'cancellationNext' => $this->appointment->nextStepForTheCustomer(),
                // Back to Homie with the job already named, not to the home page.
                'bookAgainUrl' => url('/portal/chat?q='.rawurlencode('I need '.(Typed::filled($this->appointment->display_service_title) ?? 'a pro').'.')),
                'bookAgainLabel' => $this->appointment->nextStepLabelForTheCustomer(),
            ],
        );
    }

    /**
     * A permanently undeliverable address is a fact, not a transient error. More in
     * docs/internal/audit/AppointmentNotificationMail.md.
     */
    public function failed(Throwable $e): void
    {
        if (! $this->isPermanentBounce($e)) {
            return;
        }

        // The server's code, not its words: those repeat the address.
        Log::warning('[AppointmentMail] Undeliverable address; email notifications off.', [
            'user_id' => $this->user->id,
            'code' => preg_match(self::PERMANENT_BOUNCE, $e->getMessage(), $code) === 1 ? $code[0] : null,
        ]);

        $this->user->forceFill(['email_notifications' => false])->saveQuietly();
    }

    /** The customer's subject; a job with no title reads "Your appointment is confirmed", never "Your Your appointment appointment". */
    protected function getSubject(): string
    {
        $title = Typed::filled($this->appointment->display_service_title);
        $named = static fn (string $label): string => $title !== null ? "{$label}: {$title}" : $label;
        $titled = static fn (string $withTitle, string $without): string => $title !== null ? $withTitle : $without;
        $tag = $this->appointment->isQaTest() ? '[TEST] ' : '';

        return $tag.match ($this->type) {
            'new_service' => $named('Scheduled'),
            'cancelled' => $named($this->didNotHappen() ? 'Off the calendar' : 'Cancelled'),
            'accepted' => $titled("Your {$title} appointment is confirmed", 'Your appointment is confirmed'),
            'rescheduled' => $named('Rescheduled'),
            'en_route' => 'Your pro is on the way',
            'work_started' => $titled("Work has started on your {$title}", 'Work has started'),
            'work_complete' => $titled("{$title} is done. How did it go?", 'The work is done. How did it go?'),
            'work_declined' => $named('Declined'),
            'booking_declined' => $named('Not going ahead'),
            'pro_changed' => $titled("A new pro for your {$title}", 'A new pro for your appointment'),
            'work_accepted' => $titled("The customer approved your work on {$title}", 'The customer approved your work'),
            'day_before_reminder' => $titled("Reminder: {$title} is tomorrow", 'Reminder: your appointment is tomorrow'),
            'hour_before_reminder' => $titled("{$title} starts in about an hour", 'Your appointment starts in about an hour'),
            'review_reminder' => $titled("How did your {$title} appointment go?", 'How did your appointment go?'),
            'new_client' => $named('New booking'),
            default => $named('Update'),
        };
    }

    /** Who is coming, as the customer will know them, and a number that rings them.
     * @return array<string, mixed> */
    protected function getContractorInfo(): array
    {
        $company = $this->appointment->company;
        $owner = $company?->owner;
        $person = trim(($owner->first_name ?? '').' '.($owner->last_name ?? ''));
        $phone = $company?->phoneForItsCustomers();

        return [
            'company_name' => $company->name ?? $this->companyLabel,
            // The owner's own name, when it says something the business name does not.
            'person' => $person !== '' && $person !== $company?->name ? $person : null,
            'phone' => Phone::readable($phone),
            'phone_dial' => Phone::dial($phone),
        ];
    }

    /** The email as the pro reads it. */
    private function proContent(): Content
    {
        $copy = $this->proCopy();
        $phone = $copy->customerPhone();
        $hasPrice = filled($this->appointment->price_range) || (float) $this->appointment->price > 0;

        return new Content(
            view: 'emails.appointments.pro-job',
            with: [
                ...$copy->wording(),
                'appointment' => $this->appointment,
                'user' => $this->user,
                'type' => $this->type,
                'customerName' => $this->customerLabel,
                'customerPhone' => Phone::readable($phone),
                'customerPhoneDial' => Phone::dial($phone),
                'serviceName' => Typed::filled($this->appointment->display_service_title) ?? 'Job',
                // With no street, the area as the panel and the job's page name it: "Biloxi, MS 39531", not a bare ZIP.
                'address' => $this->appointment->lacksAStreet() ? $this->appointment->area() : Typed::filled($this->appointment->service_address),
                'noStreet' => $this->appointment->lacksAStreet(),
                'scheduledAt' => $this->appointment->scheduled_at?->copy()->setTimezone(Timezone::BUSINESS),
                'displayPrice' => $hasPrice ? $this->appointment->display_price : null,
            ],
        );
    }

    /** @param  array<string, mixed>  $with */
    private function customerContent(array $with): Content
    {
        return match ($this->type) {
            'new_service' => new Content(view: 'emails.appointments.new-service', with: $with),
            'cancelled' => new Content(view: 'emails.appointments.cancelled', with: $with),
            'accepted' => new Content(view: 'emails.appointments.accepted', with: $with),
            'rescheduled' => new Content(view: 'emails.appointments.rescheduled', with: $with),
            'en_route' => new Content(view: 'emails.appointments.en-route', with: $with),
            'work_started' => new Content(view: 'emails.appointments.work-started', with: $with),
            'work_complete' => new Content(view: 'emails.appointments.work-complete', with: $with),
            'work_declined' => new Content(view: 'emails.appointments.work-declined', with: $with),
            'booking_declined' => new Content(view: 'emails.appointments.booking-declined', with: $with),
            'pro_changed' => new Content(view: 'emails.appointments.pro-changed', with: $with),
            'work_accepted' => new Content(view: 'emails.appointments.work-accepted', with: $with),
            'day_before_reminder' => new Content(view: 'emails.appointments.day-before-reminder', with: $with),
            'hour_before_reminder' => new Content(view: 'emails.appointments.hour-before-reminder', with: $with),
            'review_reminder' => new Content(view: 'emails.appointments.review-reminder', with: $with),
            'new_client' => new Content(view: 'emails.appointments.new-client', with: $with),
            default => new Content(view: 'emails.appointments.default', with: $with),
        };
    }

    /**
     * A customer who answers the email reaches someone who can answer: the
     * business, or the team when the team called the job off and the pro does
     * not know why. Never an unread sending address.
     *
     * @return list<Address>
     */
    private function replyAddresses(): array
    {
        if ($this->appointment->user_id !== $this->user->id || $this->user->id === $this->appointment->company?->owner_id) {
            return [];
        }

        if ($this->repliesReachUs()) {
            return [TeamInbox::replyTo()];
        }

        $business = $this->appointment->company?->replyToAddress();

        return ($business ?? '') !== '' ? [new Address(($business ?? ''), $this->companyLabel)] : [];
    }

    /** The Hometown team answers a reply when it called the job off, and when the business is gone. */
    private function repliesReachUs(): bool
    {
        return $this->calledOffByTheTeam() || $this->appointment->cancellation_reason === CancellationReason::AccountDeleted;
    }

    /** A visit that didn't happen, by whoever said so: taken off the calendar, not cancelled. */
    private function didNotHappen(): bool
    {
        return $this->appointment->didNotHappen();
    }

    private function calledOffByTheTeam(): bool
    {
        return in_array($this->appointment->cancellation_reason, [CancellationReason::TeamCancelled, CancellationReason::TeamDeclined, CancellationReason::TeamSaysItDidNotHappen], true);
    }

    /** The owner of the booked business is reading, and the event has a version for them. */
    private function forPro(): bool
    {
        // The pro a job was moved away from does not own it any more, and still reads the pro's version.
        return $this->type === 'moved_away' || (in_array($this->type, self::PRO_TYPES, true)
            && $this->appointment->company?->owner_id === $this->user->id);
    }

    /** When it happened on the job, where the business is: the work started, or it was finished. */
    private function happenedAt(): ?CarbonInterface
    {
        $status = match ($this->type) {
            'work_started' => 'in_progress',
            'work_complete', 'review_reminder' => 'completed',
            default => null,
        };
        $at = $status !== null ? Typed::filled($this->appointment->histories()->where('status', $status)->latest('id')->value('created_at')) : null;

        return $at !== null ? Date::parse($at)->setTimezone(Timezone::BUSINESS) : null;
    }

    /**
     * Whether the SMTP server rejected this permanently (5.x.x) rather than asking for a later try (4.x.x greylisting,
     * throttling, downtime).
     */
    private function isPermanentBounce(Throwable $e): bool
    {
        return preg_match(self::PERMANENT_BOUNCE, $e->getMessage()) === 1;
    }

    private function proCopy(): ProJobMailCopy
    {
        return new ProJobMailCopy($this->appointment, $this->type, $this->customerLabel);
    }
}
