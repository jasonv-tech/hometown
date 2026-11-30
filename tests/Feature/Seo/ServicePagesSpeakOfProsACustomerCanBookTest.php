<?php

declare(strict_types=1);

namespace Tests\Feature\Seo;

use App\Models\Company;
use App\Models\Listing;
use App\Models\ListingPackage;
use App\Models\Specialty;
use App\Models\SpecialtySubtype;
use App\Models\User;
use App\Models\UsLocation;
use App\Services\SeoContentService;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Override;
use ReflectionMethod;
use Tests\TestCase;

/**
 * A service page counted every active business with the service as "pros
 * available", and took its price range from their listings, verified or not:
 * a sign-up nobody can book set the prices a customer read.
 */
final class ServicePagesSpeakOfProsACustomerCanBookTest extends TestCase
{
    use RefreshDatabase;

    private SpecialtySubtype $gutters;

    private UsLocation $biloxi;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->gutters = SpecialtySubtype::create([
            'specialty_id' => Specialty::create(['name' => 'Exterior', 'slug' => 'exterior'])->id,
            'name' => 'Gutter cleaning', 'tags' => ['gutter'],
        ]);
        $this->biloxi = UsLocation::create([
            'city' => 'Biloxi', 'state_name' => 'Mississippi', 'state_abbr' => 'MS', 'zipcode' => '39531',
            'latitude' => 30.3960, 'longitude' => -88.8853, 'city_slug' => 'biloxi',
        ]);
    }

    public function test_only_pros_a_customer_can_book_are_counted_and_priced(): void
    {
        $this->pro('verified', 180, 220);
        $this->pro('unverified', 40, 900);

        $data = new ReflectionMethod(SeoContentService::class, 'getDynamicData')
            ->invoke(resolve(SeoContentService::class), $this->gutters, $this->biloxi);

        $this->assertSame(1, data_get($data, 'contractor_count'));
        $this->assertSame([180.0, 220.0], [Typed::float(data_get($data, 'min_price')), Typed::float(data_get($data, 'max_price'))]);
    }

    public function test_pages_already_saved_say_where_the_range_comes_from(): void
    {
        DB::table('seo_pages')->insert([
            'specialty_subtype_id' => $this->gutters->id, 'us_location_id' => $this->biloxi->id,
            'slug' => 'exterior/gutter-cleaning/biloxi-ms', 'title' => 'Gutter cleaning in Biloxi', 'meta_description' => '-',
            'canonical_url' => 'https://wfskills.com/services/exterior/gutter-cleaning/biloxi-ms', 'status' => 'published',
            'content_body' => '<p>Gutters clog.</p><p>Based on current listings in your area, Gutter cleaning typically ranges from <strong>$180 to $220</strong>.</p>',
        ]);

        $this->migrate('2026_09_26_000004_seo_prices_say_where_they_come_from.php');

        $this->assertSame(
            '<p>Gutters clog.</p><p>Pros on Hometown Workforce list prices for gutter cleaning from <strong>$180 to $220</strong>.</p>',
            DB::table('seo_pages')->value('content_body'),
        );
    }

    private function pro(string $verification, int $from, int $to): Company
    {
        $owner = User::factory()->create([
            'is_contractor' => true, 'is_active' => true, 'email_verified_at' => now(),
            'contractor_account_status' => 'active', 'contractor_verification_status' => $verification,
        ]);
        $pro = Company::create(['owner_id' => $owner->id, 'name' => "Gulf Gutters {$owner->id}", 'is_active' => true]);
        $pro->forceFill(['service_area' => 'Biloxi', 'latitude' => 30.40, 'longitude' => -88.89])->save();
        $pro->specialtySubtypes()->attach($this->gutters->id);
        $listing = Listing::create(['company_id' => $pro->id, 'title' => 'Gutter cleaning', 'price' => $from]);
        ListingPackage::create(['listing_id' => $listing->id, 'title' => 'Two-story home', 'price' => $from, 'price_min' => $from, 'price_max' => $to]);

        return $pro;
    }
}
