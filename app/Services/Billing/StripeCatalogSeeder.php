<?php

declare(strict_types=1);

namespace App\Services\Billing;

use App\Domain\Credits\PricingCatalog;
use RuntimeException;
use Stripe\Exception\InvalidRequestException;
use Stripe\StripeClient;

/**
 * What the Estimate API sells, made in Stripe once: the two meters, a product per pack and plan,
 * and their prices in USD with an option for each other currency the catalog prices. Products
 * carry fixed ids and prices fixed lookup keys, so a second run finds them and makes nothing.
 */
final readonly class StripeCatalogSeeder
{
    private const string PREFIX = 'hometown_';

    public function __construct(
        private StripeClient $stripe,
        private PricingCatalog $catalog,
        private string $creditsMeterEvent,
        private string $recordsMeterEvent,
    ) {}

    public static function client(string $key, string $apiBase): StripeClient
    {
        if ($key === '') {
            throw new RuntimeException('STRIPE_SECRET is not set.');
        }

        return new StripeClient(['api_key' => $key, 'api_base' => $apiBase]);
    }

    /** @return array<string, string> the environment lines to set, name => value */
    public function seed(): array
    {
        $credits = $this->meter($this->creditsMeterEvent, 'Hometown credits', 'sum');
        $records = $this->meter($this->recordsMeterEvent, 'Hometown stored records', 'last');
        $env = ['STRIPE_METER_ID' => $credits, 'STRIPE_RECORDS_METER_ID' => $records];

        foreach ($this->catalog->packNames() as $pack) {
            $product = $this->product($pack, number_format($this->catalog->packCredits($pack)).' Hometown credits');
            $env['STRIPE_PRICE_'.strtoupper($pack)] = $this->price($pack, $product, $this->catalog->packAmountCents($pack));
        }

        $product = $this->product('api_business', 'Estimate API Business');
        $env['STRIPE_PRICE_API_BUSINESS_BASE'] = $this->price('api_business_base', $product, $this->catalog->planAmountCents('api_business'), monthly: true);
        $env['STRIPE_PRICE_API_BUSINESS_METERED'] = $this->price('api_business_metered', $product, 1, monthly: true, meter: $credits);

        $product = $this->product('records_addon', 'Records add-on');
        $env['STRIPE_PRICE_RECORDS_ADDON_BASE'] = $this->price('records_addon_base', $product, $this->catalog->planAmountCents('records_addon'), monthly: true);
        $env['STRIPE_PRICE_RECORDS_ADDON_METERED'] = $this->recordsOverage($product, $records);

        return $env;
    }

    private function meter(string $event, string $name, string $aggregation): string
    {
        foreach ($this->stripe->billing->meters->all(['status' => 'active', 'limit' => 100])->autoPagingIterator() as $meter) {
            if ($meter->event_name === $event) {
                return $meter->id;
            }
        }

        return $this->stripe->billing->meters->create([
            'display_name' => $name,
            'event_name' => $event,
            'default_aggregation' => ['formula' => $aggregation],
            'customer_mapping' => ['type' => 'by_id', 'event_payload_key' => 'stripe_customer_id'],
            'value_settings' => ['event_payload_key' => 'value'],
        ])->id;
    }

    private function product(string $name, string $label): string
    {
        $id = self::PREFIX.$name;
        try {
            return $this->stripe->products->retrieve($id)->id;
        } catch (InvalidRequestException $invalidRequestException) {
            if ($invalidRequestException->getHttpStatus() !== 404) {
                throw $invalidRequestException;
            }
        }

        return $this->stripe->products->create(['id' => $id, 'name' => $label, 'tax_code' => 'txcd_10000000', 'metadata' => ['catalog' => $name]])->id;
    }

    /** A flat price in USD with the other currencies scaled by what a credit costs in each; monthly and metered when asked. */
    private function price(string $name, string $product, int $usdMinor, bool $monthly = false, ?string $meter = null): string
    {
        $found = $this->lookup($name);
        if ($found !== null) {
            return $found;
        }

        $options = [];
        foreach ($this->catalog->currencies() as $currency => $perCredit) {
            if ($currency !== 'usd') {
                $options[$currency] = ['unit_amount' => $usdMinor * $perCredit, 'tax_behavior' => 'exclusive'];
            }
        }

        $recurring = $meter === null ? ['interval' => 'month'] : ['interval' => 'month', 'usage_type' => 'metered', 'meter' => $meter];

        return $this->stripe->prices->create([
            'currency' => 'usd', 'product' => $product, 'unit_amount' => $usdMinor, 'lookup_key' => self::PREFIX.$name,
            'tax_behavior' => 'exclusive', 'currency_options' => $options, 'metadata' => ['catalog' => $name],
            ...($monthly ? ['recurring' => $recurring] : []),
        ])->id;
    }

    /** The included records free, then the overage per record: a graduated price on the records meter. */
    private function recordsOverage(string $product, string $meter): string
    {
        $found = $this->lookup('records_addon_metered');
        if ($found !== null) {
            return $found;
        }

        $included = $this->catalog->includedRecords('records_addon');
        $per1000 = $this->catalog->overageCentsPer1000('records_addon');
        $tiers = static fn (int $factor): array => [
            ['up_to' => $included, 'unit_amount' => 0],
            ['up_to' => 'inf', 'unit_amount_decimal' => (string) ($per1000 * $factor / 1000)],
        ];
        $options = [];
        foreach ($this->catalog->currencies() as $currency => $perCredit) {
            if ($currency !== 'usd') {
                $options[$currency] = ['tiers' => $tiers($perCredit), 'tax_behavior' => 'exclusive'];
            }
        }

        return $this->stripe->prices->create([
            'currency' => 'usd', 'product' => $product, 'lookup_key' => self::PREFIX.'records_addon_metered',
            'billing_scheme' => 'tiered', 'tiers_mode' => 'graduated', 'tiers' => $tiers(1),
            'recurring' => ['interval' => 'month', 'usage_type' => 'metered', 'meter' => $meter],
            'tax_behavior' => 'exclusive', 'currency_options' => $options, 'metadata' => ['catalog' => 'records_addon_metered'],
        ])->id;
    }

    private function lookup(string $name): ?string
    {
        foreach ($this->stripe->prices->all(['lookup_keys' => [self::PREFIX.$name], 'limit' => 1])->data as $price) {
            return $price->id;
        }

        return null;
    }
}
