<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Support\TeamInbox;
use App\Support\Typed;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** The team answered a support request: the answer goes to the person who asked. */
final class SupportAnswerMail extends QueuedMail
{
    public function __construct(public readonly SupportMessage $answer)
    {
        $this->answer->loadMissing('ticket.user');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [TeamInbox::replyTo()],
            subject: 'We answered your request: '.($this->topic() ?? 'Support'),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.support.answer', with: [
            'firstName' => Typed::filled($this->ticket()?->user?->first_name) ?? 'there',
            'topic' => $this->topic() ?? 'Your request',
            'body' => Typed::string($this->answer->message),
            'supportUrl' => url('/portal/support'),
        ]);
    }

    private function ticket(): ?SupportTicket
    {
        $ticket = $this->answer->ticket;

        return $ticket instanceof SupportTicket ? $ticket : null;
    }

    private function topic(): ?string
    {
        return Typed::filled($this->ticket()?->subject);
    }
}
