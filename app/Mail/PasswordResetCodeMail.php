<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;

/**
 * The code the app asks for to set a new password. It went out as plain text with a padlock emoji in the subject, sent
 * while the customer waited .
 */
final class PasswordResetCodeMail extends QueuedMail
{
    use Queueable;

    public function __construct(
        public readonly string $code,
        public readonly int $minutes,
    ) {}

    public function build(): self
    {
        return $this->subject('Your Hometown Workforce reset code')
            ->view('emails.reset-code');
    }
}
