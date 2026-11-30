<?php

declare(strict_types=1);

namespace App\Jobs\Google;

use App\Models\Google\GoogleBusinessConnection;
use App\Services\Google\GoogleReviewMirrorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Throwable;

/** Mirrors every review of one connected profile; a failure is kept on the connection for the pro to see. */
final class SyncGoogleReviewsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 600];

    public function __construct(public readonly int $connectionId) {}

    public function handle(GoogleReviewMirrorService $mirror): void
    {
        $connection = GoogleBusinessConnection::query()->whereNull('revoked_at')->find($this->connectionId);
        if (! $connection instanceof GoogleBusinessConnection) {
            return;
        }

        try {
            $mirror->sync($connection);
        } catch (Throwable $throwable) {
            $connection->forceFill(['last_sync_error' => mb_substr($throwable->getMessage(), 0, 255)])->save();

            throw $throwable;
        }
    }
}
