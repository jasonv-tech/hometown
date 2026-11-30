<?php

declare(strict_types=1);

namespace App\Mail\Launch;

use App\Support\Timezone;
use App\Support\Typed;
use Carbon\CarbonImmutable;
use Illuminate\Mail\Mailables\Content;

/**
 * Jason's letter to the pros on launch day, in his words and his design (7 Nov, "Email update"). It carries the day it
 * goes out, and until the code is public its two open-source lines say the day the code opens.
 */
final class LaunchLetterMail extends LaunchMail
{
    public static function kind(): string
    {
        return 'letter';
    }

    protected function subjectLine(): string
    {
        return 'Thank you, '.$this->firstName().'. Hometown Workforce is open';
    }

    public function content(): Content
    {
        $requests = Typed::string(config('launch.requests_url'));
        $today = CarbonImmutable::now(Timezone::BUSINESS);
        $opens = CarbonImmutable::parse(Typed::string(config('launch.code_opens')), Timezone::BUSINESS)->startOfDay();

        return new Content(view: 'emails.launch.letter', with: [
            ...$this->common(),
            'developersUrl' => url('/developers'),
            'requestsUrl' => $requests,
            // The link reads as the address it opens, never as a domain that does not answer yet.
            'requestsLabel' => preg_replace('#^https?://(www\.)?#', '', rtrim($requests, '/')),
            'replyTo' => Typed::string(config('launch.reply_to')),
            // The letter carries the day it goes out.
            'dated' => $today->format('F j, Y'),
            // Before the code is public, the letter says the day it opens.
            'codeOpensOn' => $today->lt($opens) ? $opens->format('F j') : null,
        ]);
    }
}
