<?php

declare(strict_types=1);

namespace App\Providers;

use App\Actions\Chat\QueueAiReplyAction;
use App\Actions\Chat\RemindOfUnreadMessageAction;
use App\Contracts\Messaging\AiReplyQueueContract;
use App\Contracts\Messaging\UnreadReminderContract;
use Illuminate\Support\ServiceProvider;
use Override;

/** The queues the text conversations hand work to. */
final class MessagingServiceProvider extends ServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->bind(AiReplyQueueContract::class, QueueAiReplyAction::class);
        $this->app->bind(UnreadReminderContract::class, RemindOfUnreadMessageAction::class);
    }
}
