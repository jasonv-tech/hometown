<?php

declare(strict_types=1);

namespace App\Models\Platform;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Override;

/**
 * Credits granted together, spent soonest-expiring first.
 *
 * @property int $id
 * @property int $billing_customer_id
 * @property string $environment
 * @property string $kind
 * @property int $credits_total
 * @property int $credits_remaining
 * @property Carbon|null $expires_at
 * @property string|null $source
 * @property string|null $source_ref
 * @property string|null $stripe_credit_grant_id
 */
class CreditLot extends Model
{
    public const UPDATED_AT = null;

    /** What the customer reads on the lot's Credit Grant in Stripe, by source; Stripe never hears of the others. */
    public const array STRIPE_NAMES = ['stripe' => 'Credits you bought', 'free_live' => 'Free monthly credits', 'admin' => 'Credits from Hometown'];

    protected $fillable = ['billing_customer_id', 'environment', 'kind', 'credits_total', 'credits_remaining', 'expires_at', 'source', 'source_ref', 'stripe_credit_grant_id'];

    /** Live credits sold, given each month or granted by the team, not yet in Stripe and still usable. */
    public function belongsInStripe(): bool
    {
        return $this->environment === 'live'
            && $this->stripe_credit_grant_id === null
            && $this->stripeName() !== null
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function stripeName(): ?string
    {
        return is_string($this->source) ? self::STRIPE_NAMES[$this->source] ?? null : null;
    }

    /** @param  Builder<static>  $query */
    #[Scope]
    protected function inForce(Builder $query): void
    {
        $query->where(static fn (Builder $q): \Illuminate\Contracts\Database\Query\Builder => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /**
     * Lots with credits left and in force, in the order they are spent: the soonest to expire first, one that
     * never expires last.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function usable(Builder $query, string $environment): void
    {
        $query->where('environment', $environment)->where('credits_remaining', '>', 0)->inForce()
            ->orderByRaw('CASE WHEN expires_at IS NULL THEN 1 ELSE 0 END')
            ->oldest('expires_at')
            ->orderBy('id');
    }

    /**
     * Lots that should be in Stripe and are not, for customers Stripe knows.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function missingFromStripe(Builder $query): void
    {
        $query->where('environment', 'live')->whereNull('stripe_credit_grant_id')->whereIn('source', array_keys(self::STRIPE_NAMES))->inForce()
            ->whereIn('billing_customer_id', BillingCustomer::query()->select('id')->whereNotNull('stripe_customer_id'));
    }

    #[Override]
    protected function casts(): array
    {
        return ['credits_total' => 'integer', 'credits_remaining' => 'integer', 'expires_at' => 'datetime'];
    }
}
