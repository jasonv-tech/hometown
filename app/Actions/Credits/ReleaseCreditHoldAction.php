<?php

declare(strict_types=1);

namespace App\Actions\Credits;

use App\Models\Platform\CreditHold;
use App\Models\Platform\CreditLot;
use Illuminate\Support\Facades\DB;

/** Gives a hold's credits back to their lots; a hold already settled or released is left as it is. */
final readonly class ReleaseCreditHoldAction
{
    public function execute(?CreditHold $hold): void
    {
        if (! $hold instanceof CreditHold) {
            return;
        }

        DB::transaction(static function () use ($hold): void {
            $open = CreditHold::query()->whereKey($hold->id)->open()->lockForUpdate()->first();
            if ($open === null) {
                return;
            }

            foreach ($open->lot_allocations as $allocation) {
                CreditLot::query()->whereKey($allocation['lot_id'])->increment('credits_remaining', $allocation['credits']);
            }

            $open->forceFill(['released_at' => now()])->save();
        });
    }
}
