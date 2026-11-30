<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\EmailVerificationCode;
use App\Models\User;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class VerifyEmailMail extends QueuedMail
{
    public string $verifyUrl;

    /**
     * @param  string|null  $inviteCompany  the pro whose invitation waits on this email. The
     *                                      email was the one step left and did not say so, and a
     *                                      customer who did not know the sender ignored it.
     */
    public function __construct(public User $user, public EmailVerificationCode $verificationCode, public ?string $inviteCompany = null)
    {
        $this->verifyUrl = url("/email/verify/{$this->verificationCode->token}");
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->inviteCompany !== null
                ? "Verify your email to connect with {$this->inviteCompany}"
                : 'Verify your email for Hometown Workforce',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.verify-email',
            with: [
                'user' => $this->user,
                'code' => $this->verificationCode->code,
                'verifyUrl' => $this->verifyUrl,
                'expiresIn' => '24 hours',
                'inviteCompany' => $this->inviteCompany,
            ],
        );
    }
}
