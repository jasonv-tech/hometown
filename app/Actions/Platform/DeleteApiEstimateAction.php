<?php

declare(strict_types=1);

namespace App\Actions\Platform;

use App\Models\Platform\ApiEstimate;
use App\Models\Platform\ApiEvent;
use App\Models\Platform\ApiRequestLog;
use App\Models\Platform\IdempotencyKey;
use App\Services\Platform\PendingPhotos;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Erases an estimate at once with everything that held its words: its follow-ups, which repeat them, the
 * stored replays, the events, the request bodies kept for the logs and any photo still waiting.
 */
final readonly class DeleteApiEstimateAction
{
    public function __construct(private PendingPhotos $photos) {}

    /** @return int how many estimates went, the follow-ups included */
    public function __invoke(ApiEstimate $estimate): int
    {
        $chain = $this->chain($estimate);
        $ids = $chain->pluck('public_id');
        DB::transaction(static function () use ($chain, $ids): void {
            IdempotencyKey::query()->whereIn('resource_id', $ids)->delete();
            // The estimates go first: a job finishing one holds its row, so its event is written before this deletes them.
            $chain->reverse()->each(static fn (ApiEstimate $e): ?bool => $e->forceDelete());
            ApiEvent::query()->withoutGlobalScopes()->whereIn('subject_id', $ids)->delete();
            ApiRequestLog::query()->withoutGlobalScopes()->whereIn('response_body->id', $ids)->delete();
        });
        foreach ($chain as $gone) {
            $this->photos->forget($gone->public_id);
        }

        return $chain->count();
    }

    /** @return Collection<int, ApiEstimate> the estimate and every follow-up below it */
    private function chain(ApiEstimate $estimate): Collection
    {
        $chain = collect([$estimate]);
        for ($parents = $chain->pluck('id'); $parents->isNotEmpty(); $parents = $children->pluck('id')) {
            $children = ApiEstimate::withTrashed()->withoutGlobalScopes()->whereIn('parent_estimate_id', $parents)->get();
            $chain = $chain->concat($children);
        }

        return $chain;
    }
}
