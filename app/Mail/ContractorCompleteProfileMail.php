<?php

declare(strict_types=1);

namespace App\Mail;

use App\Actions\Contractors\ReadIdVerificationStatusAction;
use App\Models\User;
use App\Services\ContractorMatchability;
use App\Support\TeamInbox;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sent to a contractor whose application is held only because their profile is incomplete. Lists exactly what THEY are
 * missing (computed live, so it never asks for something already filled), in the branded layout the other contractor
 * emails use.
 */
class ContractorCompleteProfileMail extends QueuedMail
{
    public function __construct(public User $user) {}

    /** "If you run into trouble, reply to this email": the reply reaches the team. */
    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [TeamInbox::replyTo()],
            subject: $this->onlyTheId() ? 'Send your ID so customers can book you' : 'Finish your profile so customers can book you',
        );
    }

    /** No acceptable ID yet: none sent, or the last one refused. Approving waits for it. */
    public static function needsId(User $user): bool
    {
        return in_array(resolve(ReadIdVerificationStatusAction::class)->execute($user), ['none', 'rejected'], true);
    }

    public function content(): Content
    {
        $missing = resolve(ContractorMatchability::class)->missingLabels($this->user);
        $needsId = self::needsId($this->user);
        $onlyTheId = $this->onlyTheId();

        return new Content(
            view: 'emails.contractor.complete-profile',
            with: [
                'user' => $this->user,
                'userName' => $this->user->first_name,
                'missing' => $needsId ? [...$missing, 'A photo of the front of your ID'] : $missing,
                // Only the ID left: the email asks for it, and the button goes where it is sent.
                'onlyTheId' => $onlyTheId,
                'loginUrl' => config('app.url').'/login',
                'verificationUrl' => url('/portal/contractor/verification'),
            ],
        );
    }

    /** The profile is complete and only their ID is missing. */
    private function onlyTheId(): bool
    {
        return self::needsId($this->user) && resolve(ContractorMatchability::class)->missingLabels($this->user) === [];
    }
}
