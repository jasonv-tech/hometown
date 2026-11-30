<?php

declare(strict_types=1);

namespace App\Console\Commands\Platform;

use App\Models\Platform\ApiEstimate;
use App\Models\Platform\ApiEvent;
use App\Services\Platform\PendingPhotos;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;

/** An estimate is kept for its tenant's retention, then erased with everything it held: its events and any photos still waiting. */
final class PurgeEstimates extends Command
{
    protected $signature = 'platform:purge-estimates';

    protected $description = "Erase API estimates past their tenant's retention";

    public function handle(PendingPhotos $photos): int
    {
        $gone = 0;
        ApiEstimate::withoutGlobalScopes()->withTrashed()->where('expires_at', '<', now())->select(['id', 'public_id'])
            ->chunkById(500, function (Collection $estimates) use ($photos, &$gone): void {
                $ids = array_map(static fn (ApiEstimate $estimate): string => $estimate->public_id, $estimates->all());
                ApiEvent::query()->withoutGlobalScopes()->whereIn('subject_id', $ids)->delete();
                $deleted = ApiEstimate::withoutGlobalScopes()->withTrashed()->whereKey($estimates->modelKeys())->forceDelete();
                $gone += is_int($deleted) ? $deleted : 0;
                foreach ($ids as $id) {
                    $photos->forget($id);
                }
            });
        $this->info("Erased {$gone} estimates.");

        return self::SUCCESS;
    }
}
