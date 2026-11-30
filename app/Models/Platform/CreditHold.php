<?php

declare(strict_types=1);

namespace App\Models\Platform;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Override;

/**
 * Credits held for one call until it answers (settled) or fails (released).
 *
 * @property list<array{lot_id: int, credits: int}> $lot_allocations which lots gave how many
 * @property int $credits
 * @property int $id
 * @property int $billing_customer_id
 * @property int|null $api_tenant_id
 * @property string $environment
 * @property Carbon|null $settled_at
 * @property Carbon|null $released_at
 * @property Carbon|null $expires_at
 */
class CreditHold extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['billing_customer_id', 'api_tenant_id', 'environment', 'credits', 'lot_allocations', 'settled_at', 'released_at', 'expires_at'];

    /**
     * Holds neither settled nor released: a call still running, or one that never finished.
     *
     * @param  Builder<static>  $query  the account's holds
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNull('settled_at')->whereNull('released_at');
    }

    #[Override]
    protected function casts(): array
    {
        return ['lot_allocations' => 'array', 'credits' => 'integer', 'settled_at' => 'datetime', 'released_at' => 'datetime', 'expires_at' => 'datetime'];
    }
}
