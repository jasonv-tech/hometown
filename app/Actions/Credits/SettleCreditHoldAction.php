<?php

declare(strict_types=1);

namespace App\Actions\Credits;

use App\Jobs\Billing\AutoTopUpJob;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\BillingCustomer;
use App\Models\Platform\CreditHold;
use App\Models\Platform\CreditLedgerEntry;
use Illuminate\Support\Facades\DB;

/** Charges a call's hold as one consumption entry in the ledger, and lets the automatic top-up look at the balance. */
final readonly class SettleCreditHoldAction
{
    /** False when the hold was already given back, so the call must not count as paid. */
    public function execute(ApiTenant $tenant, ?CreditHold $hold, string $source, ?string $sourceRef, ?int $apiRequestId, ?int $apiEstimateId): bool
    {
        if (! $hold instanceof CreditHold) {
            return true;
        }

        return DB::transaction(static function () use ($tenant, $hold, $source, $sourceRef, $apiRequestId, $apiEstimateId): bool {
            $open = CreditHold::query()->whereKey($hold->id)->open()->lockForUpdate()->first();
            if ($open === null) {
                return CreditHold::query()->whereKey($hold->id)->whereNotNull('settled_at')->exists();
            }

            $open->forceFill(['settled_at' => now()])->save();
            $customer = BillingCustomer::forTenant($tenant);
            CreditLedgerEntry::record($customer, [
                'api_tenant_id' => $tenant->id, 'environment' => $open->environment, 'kind' => 'consumption', 'delta_credits' => -$open->credits,
                'lot_allocations' => $open->lot_allocations, 'source' => $source, 'source_ref' => $sourceRef,
                'api_request_id' => $apiRequestId, 'api_estimate_id' => $apiEstimateId,
            ]);
            if ($open->environment === 'live' && $customer->auto_topup_threshold !== null) {
                // The job checks the balance again and charges at most once while a top-up is on its way.
                dispatch(new AutoTopUpJob($customer->id))->afterCommit();
            }

            return true;
        });
    }
}
