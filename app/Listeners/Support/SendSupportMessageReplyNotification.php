<?php

declare(strict_types=1);

namespace App\Listeners\Support;

use App\Events\Support\SupportMessageReplied;
use App\Mail\SupportAnswerMail;
use App\Mail\SupportMessageReplyMail;
use App\Support\TeamInbox;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * A message on a support ticket goes to whoever did not write it: the
 * customer's or pro's message to the team, and the team's answer to the
 * person who opened the ticket.
 */
final readonly class SendSupportMessageReplyNotification
{
    public function handle(SupportMessageReplied $event): void
    {
        $message = $event->message->loadMissing('ticket.user');
        $owner = $message->ticket?->user;
        $recipients = $message->is_from_support
            ? ($owner?->hasDeliverableEmail() === true ? [$owner->email] : [])
            : TeamInbox::addresses();
        if ($recipients === []) {
            return;
        }

        try {
            Mail::to($recipients)->send($message->is_from_support
                ? new SupportAnswerMail($message)
                : new SupportMessageReplyMail($message));

            Log::info('Support message notification sent', [
                'message_id' => $message->id,
                'ticket_id' => $message->ticket_id,
                'to' => $message->is_from_support ? 'owner' : 'team',
            ]);
        } catch (Exception $exception) {
            Log::error('Support message notification failed', [
                'message_id' => $message->id,
                'ticket_id' => $message->ticket_id,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
