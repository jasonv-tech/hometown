<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Google\GoogleReviewMirrorService;
use Illuminate\Console\Command;

/** Deletes mirrored Google reviews and ratings past their 30 days. */
final class GooglePurgeExpired extends Command
{
    protected $signature = 'google:purge-expired';

    protected $description = 'Delete Google reviews and ratings kept longer than 30 days';

    public function handle(GoogleReviewMirrorService $mirror): int
    {
        $this->info($mirror->purgeExpired().' rows deleted.');

        return self::SUCCESS;
    }
}
