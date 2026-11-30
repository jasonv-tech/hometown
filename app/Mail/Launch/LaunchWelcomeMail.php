<?php

declare(strict_types=1);

namespace App\Mail\Launch;

use Illuminate\Mail\Mailables\Content;

/**
 * The welcome email: once to every pro on Hometown, then to each pro approved after it. Texting and Homie lead, as
 * Jason asked on 7 Nov; after December 1 they are part of the Workforce plan, so nothing calls them free.
 */
final class LaunchWelcomeMail extends LaunchMail
{
    public static function kind(): string
    {
        return 'welcome';
    }

    protected function subjectLine(): string
    {
        return 'Welcome to Hometown Workforce';
    }

    public function content(): Content
    {
        return new Content(view: 'emails.launch.welcome', with: [
            ...$this->common(),
            'dashboardUrl' => url('/portal/contractor'),
        ]);
    }
}
