<?php

declare(strict_types=1);

namespace App\Jobs\Store;

use App\Models\User;
use App\Notifications\PushNotifier;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/** A silent push that tells the pro's devices to read their capabilities again. */
final class NotifyCapabilitiesChangedJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly int $userId)
    {
        $this->onQueue('notifications');
    }

    public function handle(PushNotifier $push): void
    {
        $user = User::query()->find($this->userId);
        if ($user instanceof User) {
            $push->sendToUser($user, '', '', ['category' => 'entitlements', 'version' => (string) $user->capabilities_version], dataOnly: true);
        }
    }
}
