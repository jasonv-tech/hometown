<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Notification;
use App\Notifications\PushNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Jobs\SyncJob;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Dispatched by {@see \App\Observers\NotificationObserver} whenever an in-app Notification is created. Delivers the
 * matching FCM push to the receiver's registered devices. Push is best-effort: if Firebase is not configured the
 * PushNotifier no-ops, so the in-app notification still stands.
 */
final class DeliverNotificationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(public readonly int $notificationId) {}

    public function handle(PushNotifier $push): void
    {
        $notification = Notification::find($this->notificationId);
        if ($notification === null) {
            return;
        }

        // Quiet hours hold the push until they end; the sync queue cannot hold it, so there it is skipped.
        $hold = ($notification->receiver?->quietHoldSeconds() ?? 0);
        if ($hold > 0) {
            if (! $this->job instanceof SyncJob) {
                $this->release($hold);
            }

            return;
        }

        $delivered = $push->pushNotification($notification);

        if ($delivered > 0 && $notification->sent_at === null) {
            $notification->forceFill(['sent_at' => now()])->saveQuietly();
        }
    }

    public function failed(Throwable $e): void
    {
        Log::warning('DeliverNotificationJob failed: '.$e->getMessage());
    }
}
