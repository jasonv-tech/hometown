<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\SupportTicket;
use App\Support\Typed;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class SupportTicketCreatedMail extends QueuedMail
{
    public SupportTicket $ticket;

    public function __construct(SupportTicket $ticket)
    {
        $this->ticket = $ticket->loadMissing('user');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Ticket #{$this->ticket->id} from {$this->who()}: {$this->ticket->subject}"
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.support.ticket-created',
            with: [
                'ticket' => $this->ticket,
                'who' => $this->who(),
            ]
        );
    }

    /** Users have a first and a last name; the email read a `name` nobody has, and said "N/A". */
    private function who(): string
    {
        return Typed::filled(trim(($this->ticket->user->first_name ?? '').' '.($this->ticket->user->last_name ?? ''))) ?? 'Someone';
    }
}
