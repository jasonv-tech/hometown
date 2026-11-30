<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Services\App\LiveMaterialPricingService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Iterator;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Materials are priced at the cheapest live result, and a quantity is matched to the container the store sells. */
final class FiveGallonsOfPrimerTest extends TestCase
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['services.serpapi.key' => 'test-key']);
    }

    // The expensive version

    public function test_it_takes_the_cheapest_not_the_first(): void
    {
        $this->serpReturns([
            ['title' => 'Premium Multi-Surface Primer', 'price' => 189.00],
            ['title' => 'Contractor Primer', 'price' => 34.98],
            ['title' => 'Mid-range Primer', 'price' => 71.50],
        ]);

        $out = $this->enrich([['name' => 'primer', 'quantity' => 1, 'unit' => 'each']]);

        $this->assertEqualsWithDelta(34.98, $this->firstMaterial($out, 'unit_price'), PHP_FLOAT_EPSILON, 'the first result won, and SerpApi ranks by relevance, which is sponsored and premium');
    }

    public function test_a_result_with_no_price_does_not_win(): void
    {
        $this->serpReturns([
            ['title' => 'Call for pricing', 'price' => null],
            ['title' => 'Contractor Primer', 'price' => 34.98],
        ]);

        $out = $this->enrich([['name' => 'primer', 'quantity' => 1, 'unit' => 'each']]);

        $this->assertEqualsWithDelta(34.98, $this->firstMaterial($out, 'unit_price'), PHP_FLOAT_EPSILON);
    }

    // The five gallons

    public function test_five_gallons_priced_against_a_five_gallon_pail_is_one_pail(): void
    {
        $this->serpReturns([
            ['title' => 'BEHR 5 gal. Multi-Surface Primer', 'price' => 180.00],
        ]);

        $out = $this->enrich([
            ['name' => 'primer', 'quantity' => 5, 'unit' => 'gallon'],
        ]);

        $this->assertEqualsWithDelta(180.00, $this->total($out), PHP_FLOAT_EPSILON, 'the pail was multiplied by the gallons inside it');
        $this->assertEqualsWithDelta(1.0, $this->firstMaterial($out, 'containers'), PHP_FLOAT_EPSILON);
    }

    public function test_more_than_one_container_is_still_more_than_one(): void
    {
        $this->serpReturns([
            ['title' => 'BEHR 1 gal. Primer', 'price' => 42.00],
        ]);

        $out = $this->enrich([
            ['name' => 'primer', 'quantity' => 3, 'unit' => 'gallon'],
        ]);

        $this->assertEqualsWithDelta(126.00, $this->total($out), PHP_FLOAT_EPSILON);
    }

    /** A part-container still means buying a whole one. */
    public function test_a_partial_container_rounds_up(): void
    {
        $this->serpReturns([
            ['title' => 'BEHR 5 gal. Primer', 'price' => 180.00],
        ]);

        $out = $this->enrich([
            ['name' => 'primer', 'quantity' => 6, 'unit' => 'gallon'],
        ]);

        $this->assertEqualsWithDelta(360.00, $this->total($out), PHP_FLOAT_EPSILON, 'six gallons is two pails');
    }

    // Never under-order

    /** Reconciling needs the same kind of measure on both sides: ten fence posts stay ten posts. */
    public function test_counted_things_are_never_reconciled_away(): void
    {
        $this->serpReturns([
            ['title' => '4 in. x 4 in. x 8 ft. Pressure-Treated Post', 'price' => 12.00],
        ]);

        $out = $this->enrich([
            ['name' => '4x4 post', 'quantity' => 10, 'unit' => 'each'],
        ]);

        $this->assertEqualsWithDelta(120.00, $this->total($out), PHP_FLOAT_EPSILON);
    }

    public function test_a_title_with_no_size_changes_nothing(): void
    {
        $this->serpReturns([
            ['title' => 'Multi-Surface Primer', 'price' => 40.00],
        ]);

        $out = $this->enrich([
            ['name' => 'primer', 'quantity' => 3, 'unit' => 'gallon'],
        ]);

        $this->assertEqualsWithDelta(120.00, $this->total($out), PHP_FLOAT_EPSILON);
    }

    // Reading the size off a product title

    public static function titles(): Iterator
    {
        yield '5 gal' => ['BEHR 5 gal. Multi-Surface Primer', 5.0];
        yield '1 gal' => ['KILZ 1 gal. Interior Primer', 1.0];
        yield 'hyphenated' => ['Rust-Oleum 5-Gallon Enamel', 5.0];
        yield 'quart' => ['Minwax 1 qt. Wood Stain', 1.0];
        yield 'ounces' => ['Gorilla Glue 8 oz.', 8.0];
        yield 'pounds' => ['Quikrete 50 lb. Concrete Mix', 50.0];
        yield 'feet' => ['Pressure-Treated 8 ft. Post', 8.0];
        yield 'no size' => ['Multi-Surface Primer', null];
    }

    #[DataProvider('titles')]
    public function test_it_reads_the_container_size(string $title, ?float $expected): void
    {
        $this->assertSame($expected, LiveMaterialPricingService::packSizeIn($title));
    }

    // With no key configured, nothing changes

    public function test_without_a_key_the_model_price_stands(): void
    {
        config(['services.serpapi.key' => '']);

        $out = $this->enrich([
            ['name' => 'primer', 'quantity' => 2, 'unit' => 'gallon', 'unit_price' => 45.0],
        ]);

        $this->assertEqualsWithDelta(90.00, $this->total($out), PHP_FLOAT_EPSILON);
        $this->assertSame('approximate', $this->firstMaterial($out, 'price_source'));
    }

    /** @param array<int, array<string, mixed>> $products */
    private function serpReturns(array $products): void
    {
        Http::fake([
            'serpapi.com/*' => Http::response(['products' => $products]),
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $materials
     * @return array{materials: array<int, array<string, mixed>>, materials_total: float, priced_live: bool}
     */
    private function enrich(array $materials): array
    {
        return resolve(LiveMaterialPricingService::class)->enrich($materials);
    }

    /** @param  array<array-key, mixed>  $out */
    private function total(array $out): mixed
    {
        $this->assertArrayHasKey('materials_total', $out);

        return $out['materials_total'];
    }

    /** @param  array<array-key, mixed>  $out */
    private function firstMaterial(array $out, string $field): mixed
    {
        $this->assertArrayHasKey('materials', $out);
        $this->assertIsArray($out['materials']);
        $this->assertArrayHasKey(0, $out['materials']);
        $material = $out['materials'][0];
        $this->assertIsArray($material);
        $this->assertArrayHasKey($field, $material);

        return $material[$field];
    }
}
