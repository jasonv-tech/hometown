<?php

declare(strict_types=1);

namespace App\Domain\Credits;

use InvalidArgumentException;

/**
 * What the Estimate API sells, by name: the credit packs and the plans, with their Stripe prices.
 * A price id maps back to what it sells, which is how a paid invoice line becomes credits.
 */
final readonly class PricingCatalog
{
    /** The names a checkout gives the plans; a pack keeps the catalog's name. */
    private const array CHECKOUT_PLANS = ['plan_api_business' => 'api_business', 'addon_records' => 'records_addon'];

    /**
     * @param  array<string, array{credits: int, amount_cents: int, expires_months: int, price?: string|null}>  $packs
     * @param  array<string, array{amount_cents: int, included_credits?: int, included_records?: int, overage_cents_per_1000?: int, price?: string|null, metered_price?: string|null}>  $plans
     * @param  array<string, int>  $minorUnits  what one credit costs in each currency's minor unit
     */
    public function __construct(private array $packs, private array $plans, private array $minorUnits = ['usd' => 1]) {}

    public function isPack(string $name): bool
    {
        return array_key_exists($name, $this->packs);
    }

    public function isPlan(string $name): bool
    {
        return array_key_exists($name, $this->plans);
    }

    public function sells(string $name): bool
    {
        return $this->isPack($name) || $this->isPlan($name);
    }

    public function packCredits(string $pack): int
    {
        return $this->pack($pack)['credits'];
    }

    public function packExpiresMonths(string $pack): int
    {
        return $this->pack($pack)['expires_months'];
    }

    public function packPrice(string $pack): string
    {
        return $this->required($this->pack($pack)['price'] ?? null, $pack);
    }

    public function planPrice(string $plan): string
    {
        return $this->required($this->plan($plan)['price'] ?? null, $plan);
    }

    public function planMeteredPrice(string $plan): string
    {
        return $this->required($this->plan($plan)['metered_price'] ?? null, $plan.' (metered)');
    }

    public function includedCredits(string $plan): int
    {
        return $this->plan($plan)['included_credits'] ?? 0;
    }

    /** The pack or plan a Stripe price sells, or null for a price that is not ours (or a metered one). */
    public function productForPrice(string $priceId): ?string
    {
        foreach ($this->packs as $name => $pack) {
            if (($pack['price'] ?? null) === $priceId) {
                return $name;
            }
        }

        foreach ($this->plans as $name => $plan) {
            if (($plan['price'] ?? null) === $priceId) {
                return $name;
            }
        }

        return null;
    }

    /** A price this catalog charges, a plan's metered price included. */
    public function knowsPrice(string $priceId): bool
    {
        if ($this->productForPrice($priceId) !== null) {
            return true;
        }

        return array_any($this->plans, fn (array $plan): bool => ($plan['metered_price'] ?? null) === $priceId);
    }

    public function packAmountCents(string $pack): int
    {
        return $this->pack($pack)['amount_cents'];
    }

    public function planAmountCents(string $plan): int
    {
        return $this->plan($plan)['amount_cents'];
    }

    public function includedRecords(string $plan): int
    {
        return $this->plan($plan)['included_records'] ?? 0;
    }

    public function overageCentsPer1000(string $plan): int
    {
        return $this->plan($plan)['overage_cents_per_1000'] ?? 0;
    }

    /** @return array<string, int> one credit in each currency's minor unit */
    public function currencies(): array
    {
        return $this->minorUnits;
    }

    /** One credit in the currency's minor unit; a currency the catalog does not price is refused. */
    public function minorUnitsPerCredit(string $currency): int
    {
        return $this->minorUnits[strtolower($currency)] ?? throw new InvalidArgumentException("No credit price in {$currency}.");
    }

    /** @return list<string> */
    public function packNames(): array
    {
        return array_keys($this->packs);
    }

    /** @return array<string, string> the plans a checkout sells, by the name it takes */
    public function checkoutPlans(): array
    {
        return self::CHECKOUT_PLANS;
    }

    /** @return list<string> every name a checkout takes */
    public function checkoutNames(): array
    {
        return [...$this->packNames(), ...array_keys(self::CHECKOUT_PLANS)];
    }

    /** What a checkout name sells, or null for one the catalog does not sell. */
    public function productForCheckout(string $name): ?string
    {
        $product = $this->isPack($name) ? $name : self::CHECKOUT_PLANS[$name] ?? null;

        return $product !== null && $this->sells($product) ? $product : null;
    }

    /** @return array{credits: int, amount_cents: int, expires_months: int, price?: string|null} */
    private function pack(string $name): array
    {
        return $this->packs[$name] ?? throw new InvalidArgumentException("Unknown credit pack: {$name}");
    }

    /** @return array{amount_cents: int, included_credits?: int, included_records?: int, overage_cents_per_1000?: int, price?: string|null, metered_price?: string|null} */
    private function plan(string $name): array
    {
        return $this->plans[$name] ?? throw new InvalidArgumentException("Unknown plan: {$name}");
    }

    private function required(?string $price, string $what): string
    {
        if ($price === null || $price === '') {
            throw new InvalidArgumentException("No Stripe price for {$what}; run billing:seed-stripe and set its price id.");
        }

        return $price;
    }
}
