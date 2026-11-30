<?php

declare(strict_types=1);

namespace App\Actions\Credits;

use App\Models\Platform\BillingCustomer;
use App\Models\Platform\CreditLedgerEntry;
use App\Models\Platform\CreditLot;
use App\Models\User;
use App\Support\Offer;
use Illuminate\Support\Facades\DB;

/**
 * Charges what one operation of the app weighs to the pro's lots, soonest-expiring first and store lots last.
 * While the giveaway covers a pro who has no lots, the use is recorded at zero credits.
 */
final readonly class ChargeContractorCreditsAction
{
    /** False when the pro's lots do not hold the operation's weight. */
    public function execute(User $user, string $feature, string $sourceRef): bool
    {
        $operation = config()->string('platform.credits.features.'.$feature);
        $weight = config()->integer('platform.credits.weights.'.$operation);
        $customer = BillingCustomer::forUser($user);

        return DB::transaction(static function () use ($user, $customer, $weight, $operation, $sourceRef): bool {
            BillingCustomer::query()->whereKey($customer->id)->lockForUpdate()->first();
            $lots = CreditLot::query()->where('billing_customer_id', $customer->id)->usable('live')->reorder()
                ->orderByRaw("CASE WHEN source = 'iap' THEN 1 ELSE 0 END")->orderByRaw('CASE WHEN expires_at IS NULL THEN 1 ELSE 0 END')
                ->oldest('expires_at')->orderBy('id')->lockForUpdate()->get();
            if ($lots->isEmpty() && Offer::isFree() && ! $user->offer_exempt) {
                CreditLedgerEntry::record($customer, ['api_tenant_id' => null, 'environment' => 'live', 'kind' => 'consumption', 'delta_credits' => 0, 'lot_allocations' => [], 'source' => $operation, 'source_ref' => $sourceRef, 'note' => 'giveaway']);

                return true;
            }

            if ($lots->sum(static fn (CreditLot $lot): int => $lot->credits_remaining) < $weight) {
                return false;
            }

            $allocations = [];
            $left = $weight;
            foreach ($lots as $lot) {
                $take = min($left, $lot->credits_remaining);
                if ($take > 0) {
                    CreditLot::query()->whereKey($lot->id)->decrement('credits_remaining', $take);
                    $allocations[] = ['lot_id' => $lot->id, 'credits' => $take];
                    $left -= $take;
                }
            }

            CreditLedgerEntry::record($customer, ['api_tenant_id' => null, 'environment' => 'live', 'kind' => 'consumption', 'delta_credits' => -$weight, 'lot_allocations' => $allocations, 'source' => $operation, 'source_ref' => $sourceRef]);

            return true;
        });
    }
}
