<?php

declare(strict_types=1);

namespace App\Actions\Contact;

use App\Mail\ContactMessageMail;
use App\Mail\ContactMessageReceivedMail;
use App\Models\SupportTicket;
use App\Models\User;
use App\Support\TeamInbox;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * A message from the contact page reaches the team. From someone signed in it becomes a support ticket on their
 * account, which the panel counts and their portal shows, and they get a copy at their own address. More in
 * docs/internal/audit/SubmitContactMessageAction.md.
 */
final class SubmitContactMessageAction
{
    public function execute(string $name, string $email, string $subject, string $message, ?User $signedIn = null): bool
    {

        $ticket = $signedIn instanceof User ? SupportTicket::create([
            'user_id' => $signedIn->id,
            'subject' => $subject,
            'message' => $message,
            'priority' => 'medium',
            'status' => 'open',
        ]) : null;

        if ($ticket === null) {
            $accountUsesIt = User::where('email', $email)->exists();
            foreach (TeamInbox::addresses() as $to) {
                Mail::to($to)->queue(new ContactMessageMail($name, $email, $subject, $message, $accountUsesIt));
            }
        } elseif ($signedIn->hasDeliverableEmail()) {
            Mail::to($signedIn->email)->queue(new ContactMessageReceivedMail($signedIn->first_name !== null && $signedIn->first_name !== '' ? $signedIn->first_name : $name, $subject, $message));
        }

        // What happened, without what the person wrote or who they are.
        Log::info('contact.message_sent', ['ticket' => $ticket?->id]);

        return true;
    }
}
