<?php

declare(strict_types=1);

namespace App\Observers;

use App\Jobs\DeliverNotificationJob;
use App\Models\Notification;
use Illuminate\Support\Facades\Log;

final class NotificationObserver
{
    public function created(Notification $notification): void
    {
        // Push the notification to the receiver's devices (best-effort FCM).
        dispatch(new DeliverNotificationJob($notification->id))->onQueue('notifications');
    }

    public function updated(Notification $notification): void
    {
        // Log when the push delivery timestamp is first set.
        if ($notification->wasChanged('sent_at') && $notification->sent_at !== null) {
            Log::info(
                "Notification {$notification->id} pushed at {$notification->sent_at}"
            );
        }
    }
}
