<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The team verified the pro. When the team approved a profile that is still
 * missing what customer search needs, the email says what, instead of telling
 * the pro customers can already find them.
 */
class ContractorApprovedMail extends QueuedMail
{
    /**
     * @param  list<string>  $stillNeeded  what their profile needs before customers can find them, in their words
     */
    public function __construct(public User $user, public array $stillNeeded = []) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your business is verified',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.contractor.approved',
            with: [
                'user' => $this->user,
                'userName' => $this->user->first_name,
                'stillNeeded' => $this->stillNeeded,
                'loginUrl' => config('app.url').'/login',
            ],
        );
    }
}
