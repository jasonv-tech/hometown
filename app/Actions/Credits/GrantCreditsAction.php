<?php

declare(strict_types=1);

namespace App\Actions\Credits;

use App\Jobs\Billing\MirrorCreditGrantJob;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\BillingCustomer;
use App\Models\Platform\CreditLedgerEntry;
use App\Models\Platform\CreditLot;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;

/**
 * Credits come in lots and every movement is an entry in the ledger. A grant is a lot and its entry, written under
 * the customer's lock; a live lot Stripe should know about goes to it as a Credit Grant once committed.
 */
final readonly class GrantCreditsAction
{
    public function execute(ApiTenant $tenant, int $credits, ?DateTimeInterface $expiresAt, string $source, ?string $sourceRef = null, ?string $note = null, ?int $actorId = null, string $environment = 'live', string $kind = 'grant'): CreditLot
    {
        $customer = BillingCustomer::forTenant($tenant);

        return DB::transaction(static function () use ($tenant, $customer, $credits, $expiresAt, $source, $sourceRef, $note, $actorId, $environment, $kind): CreditLot {
            BillingCustomer::query()->whereKey($customer->id)->lockForUpdate()->first();
            $lot = CreditLot::query()->create([
                'billing_customer_id' => $customer->id, 'environment' => $environment, 'kind' => $kind,
                'credits_total' => $credits, 'credits_remaining' => $credits, 'expires_at' => $expiresAt,
                'source' => $source, 'source_ref' => $sourceRef,
            ]);
            CreditLedgerEntry::record($customer, [
                'api_tenant_id' => $tenant->id, 'environment' => $environment, 'kind' => 'grant', 'delta_credits' => $credits,
                'lot_allocations' => [['lot_id' => $lot->id, 'credits' => $credits]], 'source' => $source, 'source_ref' => $sourceRef,
                'actor_user_id' => $actorId, 'note' => $note,
            ]);
            if ($lot->belongsInStripe()) {
                dispatch(new MirrorCreditGrantJob($lot->id))->afterCommit();
            }

            return $lot;
        });
    }
}
