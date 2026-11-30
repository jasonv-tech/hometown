<?php

declare(strict_types=1);

namespace App\Actions\Credits;

use App\Models\Platform\CreditHold;
use Illuminate\Database\Eloquent\Builder;

/** Holds of calls that never finished (a worker stopped mid-call), given back by platform:release-stale-holds. */
final readonly class ReleaseStaleHoldsAction
{
    public function __construct(private ReleaseCreditHoldAction $release) {}

    /** How many holds went back. */
    public function execute(int $olderThanSeconds = 180): int
    {
        $stale = CreditHold::query()->open()
            ->where(static fn (Builder $q): \Illuminate\Contracts\Database\Query\Builder => $q->where(static fn (Builder $q): \Illuminate\Contracts\Database\Query\Builder => $q->whereNull('expires_at')->where('created_at', '<', now()->subSeconds($olderThanSeconds)))
                ->orWhere('expires_at', '<', now()))
            ->get();
        $stale->each(fn (CreditHold $hold) => $this->release->execute($hold));

        return $stale->count();
    }
}
