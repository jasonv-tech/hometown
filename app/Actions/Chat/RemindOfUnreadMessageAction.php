<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Contracts\Messaging\UnreadReminderContract;
use App\Jobs\ChatMessageUnreadReminderJob;
use Override;

/** Queues the unread-message email: two hours out, or now when it cannot wait. */
final readonly class RemindOfUnreadMessageAction implements UnreadReminderContract
{
    #[Override]
    public function remind(int $notificationId, bool $now): void
    {
        dispatch(new ChatMessageUnreadReminderJob($notificationId))->delay($now ? null : now()->addHours(2));
    }
}
