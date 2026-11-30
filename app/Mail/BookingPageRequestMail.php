<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Company;
use App\Models\Lead;
use App\Support\Phone;
use App\Support\Typed;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A visitor to the pro's booking page asked for a quote. Replying reaches the visitor. */
final class BookingPageRequestMail extends QueuedMail
{
    public function __construct(public Lead $lead, public Company $company) {}

    public function envelope(): Envelope
    {
        $name = (Typed::filled(trim($this->lead->first_name.' '.$this->lead->last_name)) ?? 'Someone');

        return new Envelope(
            replyTo: filled($this->lead->email) ? [new Address($this->lead->email, $name)] : [],
            subject: "New quote request from {$name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.contractor.booking-request',
            with: [
                'name' => (Typed::filled(trim($this->lead->first_name.' '.$this->lead->last_name)) ?? 'Someone'),
                'service' => $this->lead->service_type,
                'requestText' => $this->lead->description,
                'email' => $this->lead->email,
                'phone' => Phone::readable($this->lead->phone_e164),
                'phoneDial' => $this->lead->phone_e164,
                'companyName' => $this->company->name,
            ],
        );
    }
}
