<?php

declare(strict_types=1);

namespace App\Actions\Credits;

use App\Jobs\Store\NotifyCapabilitiesChangedJob;
use App\Models\Platform\BillingCustomer;
use App\Models\Platform\CreditLedgerEntry;
use App\Models\Platform\CreditLot;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;

/**
 * A lot of credits for a pro: bought in a store (never expires), bought on the web (twelve months), included in a
 * plugin's month, or given by a promo code. A repeated reference returns the lot it already made.
 */
final readonly class GrantContractorCreditsAction
{
    public function execute(User $user, int $credits, string $kind, string $source, string $sourceRef, ?DateTimeInterface $expiresAt): CreditLot
    {
        $customer = BillingCustomer::forUser($user);
        $lot = DB::transaction(static function () use ($customer, $credits, $kind, $source, $sourceRef, $expiresAt): CreditLot {
            BillingCustomer::query()->whereKey($customer->id)->lockForUpdate()->first();
            $made = CreditLot::query()->where('billing_customer_id', $customer->id)->where('source', $source)->where('source_ref', $sourceRef)->first();
            if ($made instanceof CreditLot) {
                return $made;
            }

            $lot = CreditLot::query()->create([
                'billing_customer_id' => $customer->id, 'environment' => 'live', 'kind' => $kind, 'credits_total' => $credits,
                'credits_remaining' => $credits, 'expires_at' => $source === 'iap' ? null : $expiresAt, 'source' => $source, 'source_ref' => $sourceRef,
            ]);
            CreditLedgerEntry::record($customer, ['api_tenant_id' => null, 'environment' => 'live', 'kind' => 'grant', 'delta_credits' => $credits, 'lot_allocations' => [['lot_id' => $lot->id, 'credits' => $credits]], 'source' => $source, 'source_ref' => $sourceRef]);

            return $lot;
        });
        dispatch(new NotifyCapabilitiesChangedJob($user->id));

        return $lot;
    }
}
