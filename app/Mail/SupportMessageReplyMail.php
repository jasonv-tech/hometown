<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\SupportMessage;
use App\Support\Typed;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class SupportMessageReplyMail extends QueuedMail
{
    public SupportMessage $message;

    public function __construct(SupportMessage $message)
    {
        $this->message = $message->loadMissing(['user', 'ticket.user']);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Ticket #{$this->message->ticket_id}: {$this->who()} wrote back"
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.support.message-reply',
            with: [
                // Not "message": a mail view's $message is Laravel's own Message object, and it wins.
                'reply' => $this->message,
                'who' => $this->who(),
            ]
        );
    }

    private function who(): string
    {
        return Typed::filled(trim(($this->message->user->first_name ?? '').' '.($this->message->user->last_name ?? ''))) ?? 'Someone';
    }
}
