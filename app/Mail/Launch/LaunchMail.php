<?php

declare(strict_types=1);

namespace App\Mail\Launch;

use App\Mail\QueuedMail;
use App\Models\User;
use App\Support\NewsStopToken;
use App\Support\Typed;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

/**
 * An email of the December 1 launch: replies go to Jason (10 Nov), and it carries the postal address and a link to stop
 * these emails, as the law asks of an email like this. A sample says on its subject that it is one.
 */
abstract class LaunchMail extends QueuedMail
{
    /** The kind recorded in launch_emails, so nobody gets one twice. */
    abstract public static function kind(): string;

    abstract protected function subjectLine(): string;

    public function __construct(public User $user, public bool $sample = false) {}

    public function firstName(): string
    {
        $name = trim((string) $this->user->first_name);

        return $name !== '' ? $name : 'there';
    }

    public function stopUrl(): string
    {
        // A sample's reader has no account to stop; the link still shows where it goes.
        return route('email.news.stop', NewsStopToken::for($this->user->id ?? 0));
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address(Typed::string(config('launch.reply_to')), Typed::string(config('launch.reply_name')))],
            subject: ($this->sample ? '[Sample] ' : '').$this->subjectLine(),
        );
    }

    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => '<'.route('email.news.stop.confirm', NewsStopToken::for($this->user->id ?? 0)).'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    /** @return array<string, string> */
    protected function common(): array
    {
        return [
            'firstName' => $this->firstName(),
            'stopUrl' => $this->stopUrl(),
            'address' => Typed::string(config('launch.mailing_address')),
            'logo' => url('/images/email-logo-jason.jpg'),
            'site' => url('/'),
        ];
    }
}
