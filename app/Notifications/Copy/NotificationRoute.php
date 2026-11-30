<?php

declare(strict_types=1);

namespace App\Notifications\Copy;

use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\JobReferral;
use App\Models\Notification;

/** Where the app opens a notification (a GoRouter path), the same for a tapped push and a row of the inbox. */
final class NotificationRoute
{
    public static function for(Notification $n): string
    {
        $id = $n->notifiable_id ?? 0;

        return match ($n->type) {
            'appointment' => $id !== 0 ? "/schedule/{$id}" : '/schedule',
            'invoice', 'deposit' => $id !== 0 ? "/invoice/{$id}" : '/invoices',
            // A chat notification points at the message or at the thread; the app opens the thread.
            'chat_message_received', 'chat' => self::path('/messages/', self::threadOf($n), '/messages'),
            // A referral opens the appointment it carries, or the referrals list.
            'job_referral_received' => self::path('/schedule/', $n->notifiable_type === JobReferral::class ? JobReferral::query()->find($id)?->appointment_id : null, '/referrals'),
            'post_comment', 'post_reaction' => $id !== 0 ? "/post/{$id}" : '/social',
            'new_follower' => $id !== 0 ? "/contractor/{$id}" : '/social',
            'connection_request', 'connection_accepted' => '/social/connections',
            'customer_created', 'new_customer' => $id !== 0 ? "/customer/{$id}" : '/customers',
            default => '/notifications',
        };
    }

    /** The conversation a chat notification belongs to, whichever it points at. */
    public static function threadOf(Notification $n): ?int
    {
        return $n->notifiable_type === ChatThread::class ? $n->notifiable_id : ChatMessage::query()->find($n->notifiable_id)?->thread_id;
    }

    private static function path(string $base, ?int $id, string $otherwise): string
    {
        return $id !== null && $id !== 0 ? $base.$id : $otherwise;
    }
}
