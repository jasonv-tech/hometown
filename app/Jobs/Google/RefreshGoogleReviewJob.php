<?php

declare(strict_types=1);

namespace App\Jobs\Google;

use App\Models\Google\GoogleBusinessConnection;
use App\Services\Google\GoogleReviewMirrorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/** Fetches one review again after Pub/Sub said it is new or changed. */
final class RefreshGoogleReviewJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly int $connectionId, public readonly string $reviewName) {}

    public function handle(GoogleReviewMirrorService $mirror): void
    {
        $connection = GoogleBusinessConnection::query()->whereNull('revoked_at')->find($this->connectionId);
        if ($connection instanceof GoogleBusinessConnection) {
            $mirror->refresh($connection, $this->reviewName);
        }
    }
}
