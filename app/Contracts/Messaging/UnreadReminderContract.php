<?php

declare(strict_types=1);

namespace App\Contracts\Messaging;

/** An email about a message on the pro's bell that nobody read, now or two hours later. */
interface UnreadReminderContract
{
    public function remind(int $notificationId, bool $now): void;
}
