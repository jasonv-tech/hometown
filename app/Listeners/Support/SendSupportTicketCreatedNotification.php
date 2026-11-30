<?php

declare(strict_types=1);

namespace App\Listeners\Support;

use App\Events\Support\SupportTicketCreated;
use App\Mail\SupportTicketCreatedMail;
use App\Support\TeamInbox;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

final readonly class SendSupportTicketCreatedNotification
{
    public function handle(SupportTicketCreated $event): void
    {
        if (str_starts_with($event->ticket->subject, '[DEMO]')) {
            return;
        }

        $adminEmails = TeamInbox::addresses();

        try {
            Mail::to($adminEmails)->send(
                new SupportTicketCreatedMail($event->ticket)
            );

            Log::info('Support ticket creation notification sent', [
                'ticket_id' => $event->ticket->id,
                'user_id' => $event->ticket->user_id,
                'recipients' => $adminEmails,
            ]);
        } catch (Exception $exception) {
            Log::error('Support ticket creation notification failed', [
                'ticket_id' => $event->ticket->id,
                'user_id' => $event->ticket->user_id,
                'recipients' => $adminEmails,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
