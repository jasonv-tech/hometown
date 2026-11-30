<?php

declare(strict_types=1);

namespace App\Models\Platform;

use Illuminate\Database\Eloquent\Model;
use Override;

/** Every change to a balance, with the balance after it. Written once. */
class CreditLedgerEntry extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'billing_customer_id', 'api_tenant_id', 'meter_batch_id', 'environment', 'kind', 'delta_credits', 'balance_after', 'lot_allocations', 'source',
        'source_ref', 'api_request_id', 'api_estimate_id', 'actor_user_id', 'idempotency_key', 'note', 'occurred_at',
    ];

    /**
     * Writes one movement with the balance it leaves in its environment.
     *
     * @param  array{api_tenant_id: int|null, environment: string, kind: string, delta_credits: int, lot_allocations: list<array{lot_id: int, credits: int}>, source: string, source_ref: string|null, api_request_id?: int|null, api_estimate_id?: int|null, actor_user_id?: int|null, note?: string|null}  $movement
     */
    public static function record(BillingCustomer $customer, array $movement): self
    {
        return self::query()->create([
            ...$movement,
            'billing_customer_id' => $customer->id,
            'balance_after' => $customer->balance($movement['environment']),
            'occurred_at' => now(),
        ]);
    }

    #[Override]
    protected function casts(): array
    {
        return ['lot_allocations' => 'array', 'delta_credits' => 'integer', 'balance_after' => 'integer', 'occurred_at' => 'datetime'];
    }
}
