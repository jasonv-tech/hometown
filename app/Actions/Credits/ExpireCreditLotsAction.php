<?php

declare(strict_types=1);

namespace App\Actions\Credits;

use App\Models\Platform\BillingCustomer;
use App\Models\Platform\CreditLedgerEntry;
use App\Models\Platform\CreditLot;
use Illuminate\Support\Facades\DB;

/**
 * Lots past their expiry, emptied with an expiry entry each so the ledger still adds up. Lots bought in an app
 * store (source iap) are the store's to expire and are never touched.
 */
final readonly class ExpireCreditLotsAction
{
    /** How many lots were emptied. */
    public function execute(): int
    {
        $expired = 0;
        CreditLot::query()->where('credits_remaining', '>', 0)->whereNotNull('expires_at')->where('expires_at', '<=', now())
            ->where('source', '!=', 'iap')->orderBy('id')->get(['id'])
            ->each(static function (CreditLot $due) use (&$expired): void {
                DB::transaction(static function () use ($due, &$expired): void {
                    $lot = CreditLot::query()->whereKey($due->id)->lockForUpdate()->first();
                    if ($lot === null || $lot->credits_remaining === 0) {
                        return;
                    }

                    $left = $lot->credits_remaining;
                    $lot->forceFill(['credits_remaining' => 0])->save();
                    CreditLedgerEntry::record(BillingCustomer::query()->findOrFail($lot->billing_customer_id), [
                        'api_tenant_id' => null, 'environment' => $lot->environment, 'kind' => 'expiry', 'delta_credits' => -$left,
                        'lot_allocations' => [['lot_id' => $lot->id, 'credits' => $left]], 'source' => 'expiry', 'source_ref' => (string) $lot->id,
                    ]);
                    $expired++;
                });
            });

        return $expired;
    }
}
