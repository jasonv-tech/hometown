<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\DeviceToken;
use App\Notifications\PushNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * A push that came in during someone's quiet hours, sent when their window opens. Dispatched already delayed by {@see
 * PushNotifier::sendToUser}, so it sends without asking the clock again: asking again is what made a job on the sync
 * queue call itself until the stack ran out (24-sep).
 */
final class DeliverHeldPush implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 30;

    /** @param  array<string, string>  $data */
    public function __construct(
        public readonly int $userId,
        public readonly string $title,
        public readonly string $body,
        public readonly array $data = [],
        public readonly bool $dataOnly = false,
    ) {}

    public function handle(PushNotifier $push): void
    {
        $tokens = array_values(array_filter(DeviceToken::where('user_id', $this->userId)->pluck('fcm_token')->all(), is_string(...)));
        if ($tokens !== []) {
            $push->send($tokens, $this->title, $this->body, $this->data, $this->dataOnly);
        }
    }
}
