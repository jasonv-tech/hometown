<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Credits\PricingCatalog;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/** The catalog by name, and a Stripe price back to what it sells. */
final class PricingCatalogTest extends TestCase
{
    public function test_packs_and_plans_by_name(): void
    {
        $catalog = $this->catalog();

        $this->assertTrue($catalog->isPack('credits_2500'));
        $this->assertFalse($catalog->isPack('api_business'));
        $this->assertTrue($catalog->sells('api_business'));
        $this->assertFalse($catalog->sells('credits_1'));
        $this->assertSame(2500, $catalog->packCredits('credits_2500'));
        $this->assertSame(12, $catalog->packExpiresMonths('credits_2500'));
        $this->assertSame(12000, $catalog->includedCredits('api_business'));
        $this->assertSame(0, $catalog->includedCredits('records_addon'));
        $this->assertSame(['credits_2500'], $catalog->packNames());
    }

    public function test_a_price_maps_back_and_a_metered_price_sells_nothing(): void
    {
        $catalog = $this->catalog();

        $this->assertSame('credits_2500', $catalog->productForPrice('price_a'));
        $this->assertSame('api_business', $catalog->productForPrice('price_b'));
        $this->assertNull($catalog->productForPrice('price_m'));
        $this->assertNull($catalog->productForPrice(''));
    }

    public function test_a_missing_price_or_currency_is_refused_by_name(): void
    {
        $catalog = $this->catalog();

        $this->assertSame(18, $catalog->minorUnitsPerCredit('MXN'));
        $this->expectExceptionObject(new InvalidArgumentException('No Stripe price for records_addon; run billing:seed-stripe and set its price id.'));
        $catalog->planPrice('records_addon');
    }

    public function test_an_unknown_currency_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->catalog()->minorUnitsPerCredit('eur');
    }

    private function catalog(): PricingCatalog
    {
        return new PricingCatalog(
            ['credits_2500' => ['credits' => 2500, 'amount_cents' => 2500, 'expires_months' => 12, 'price' => 'price_a']],
            ['api_business' => ['amount_cents' => 9900, 'included_credits' => 12000, 'price' => 'price_b', 'metered_price' => 'price_m'], 'records_addon' => ['amount_cents' => 1900, 'price' => null]],
            ['usd' => 1, 'mxn' => 18],
        );
    }
}
