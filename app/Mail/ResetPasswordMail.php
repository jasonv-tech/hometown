<?php

declare(strict_types=1);

namespace App\Mail;

class ResetPasswordMail extends QueuedMail
{
    public function __construct(public string $url) {}

    public function build(): static
    {
        return $this->subject('Reset your Hometown Workforce password')
            ->view('emails.reset-password')
            ->with(['url' => $this->url]);
    }
}
