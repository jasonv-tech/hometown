<?php

declare(strict_types=1);

namespace App\Models\Platform;

use App\Data\Billing\BillingAccount;
use App\Models\User;
use App\Support\StripeValue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Override;

/**
 * Who holds the credits and pays for them: Stripe's customer, with what an invoice and the tax need, its monthly
 * cap and its automatic top-up.
 *
 * @property int $id
 * @property string $owner_type
 * @property int $owner_id
 * @property string|null $stripe_customer_id
 * @property string|null $email
 * @property string|null $country
 * @property string $currency
 * @property string|null $legal_name
 * @property string|null $tax_id
 * @property string|null $tax_status
 * @property array{line1?: string, line2?: string, city?: string, region?: string, postal_code?: string, country?: string}|null $address
 * @property int|null $monthly_cap_credits
 * @property int|null $auto_topup_threshold
 * @property string|null $auto_topup_pack
 * @property bool $card_on_file
 * @property string|null $auto_topup_invoice_id
 * @property Carbon|null $auto_topup_started_at
 * @property Carbon|null $auto_topup_paused_at
 * @property string|null $stripe_tax_id
 */
class BillingCustomer extends Model
{
    protected $fillable = [
        'owner_type', 'owner_id', 'stripe_customer_id', 'email', 'country', 'currency',
        'legal_name', 'address', 'tax_id', 'tax_status', 'monthly_cap_credits', 'auto_topup_threshold', 'auto_topup_pack', 'card_on_file',
    ];

    /** The tenant's customer, made the first time it is needed with the tenant's billing email, country and currency. */
    public static function forTenant(ApiTenant $tenant): self
    {
        if ($tenant->billingCustomer instanceof self) {
            return $tenant->billingCustomer;
        }

        return DB::transaction(static function () use ($tenant): self {
            $customer = self::query()->firstOrCreate(
                ['owner_type' => 'api_tenant', 'owner_id' => $tenant->id],
                ['email' => $tenant->billing_email, 'country' => $tenant->country_code, 'currency' => $tenant->currency],
            );
            $tenant->forceFill(['billing_customer_id' => $customer->id])->save();
            // A billingCustomer read before this point cached null; the tenant now carries its customer.
            $tenant->setRelation('billingCustomer', $customer);

            return $customer;
        });
    }

    /** A pro's customer, for the credits the app spends, made the first time it is needed. */
    public static function forUser(User $user): self
    {
        return self::query()->firstOrCreate(
            ['owner_type' => 'user', 'owner_id' => $user->id],
            ['email' => $user->email, 'country' => 'US', 'currency' => 'USD'],
        );
    }

    /** The customer of a Stripe customer id, or null for one that is not ours. */
    public static function byStripeId(string $stripeCustomerId): ?self
    {
        return $stripeCustomerId === '' ? null : self::query()->where('stripe_customer_id', $stripeCustomerId)->first();
    }

    /**
     * The API account a Stripe invoice bills, through its customer.
     *
     * @param  array<mixed>  $invoice
     */
    public static function tenantBilledBy(array $invoice): ?ApiTenant
    {
        return self::byStripeId(StripeValue::text($invoice['customer'] ?? null))?->tenant();
    }

    /** The API account that pays through this customer: the first one that points at it. */
    public function tenant(): ?ApiTenant
    {
        return ApiTenant::query()->where('billing_customer_id', $this->id)->oldest('id')->first();
    }

    /** @return HasMany<CreditLot, $this> */
    public function lots(): HasMany
    {
        return $this->hasMany(CreditLot::class);
    }

    /** What the usable lots of one environment still hold. */
    public function balance(string $environment = 'live'): int
    {
        return $this->lots()->usable($environment)->get(['credits_remaining'])->sum(static fn (CreditLot $lot): int => $lot->credits_remaining);
    }

    /**
     * What is left against what the lots still in force held when granted; both 0 for a customer that never had
     * credits in the environment, or whose lots all expired.
     *
     * @return array{remaining: int, granted: int}
     */
    public function standing(string $environment = 'live'): array
    {
        $standing = ['remaining' => 0, 'granted' => 0];
        $this->lots()->where('environment', $environment)->inForce()->get(['credits_total', 'credits_remaining'])
            ->each(static function (CreditLot $lot) use (&$standing): void {
                $standing['remaining'] += $lot->credits_remaining;
                $standing['granted'] += $lot->credits_total;
            });

        return $standing;
    }

    /** Who pays, as Stripe is told for its customer, its invoices and the tax. */
    public function account(): BillingAccount
    {
        return new BillingAccount(
            id: $this->id,
            email: (string) $this->email,
            country: (string) $this->country,
            currency: $this->currency,
            legalName: $this->legal_name,
            address: $this->address,
            taxExempt: $this->tax_status === 'exempt',
        );
    }

    /** @return list<'legal_name'|'address'|'country'> what an invoice with tax needs and the profile does not have */
    public function missingProfile(): array
    {
        $address = $this->address ?? [];

        return array_values(array_filter([
            trim((string) $this->legal_name) === '' ? 'legal_name' : null,
            trim($address['line1'] ?? '') === '' || trim($address['postal_code'] ?? '') === '' ? 'address' : null,
            trim($address['country'] ?? (string) $this->country) === '' ? 'country' : null,
        ]));
    }

    #[Override]
    protected function casts(): array
    {
        return ['owner_id' => 'integer', 'address' => 'array', 'monthly_cap_credits' => 'integer', 'auto_topup_threshold' => 'integer', 'card_on_file' => 'boolean', 'auto_topup_started_at' => 'datetime', 'auto_topup_paused_at' => 'datetime'];
    }
}
