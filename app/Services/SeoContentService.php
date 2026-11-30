<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Company;
use App\Models\Listing;
use App\Models\ListingPackage;
use App\Models\Review;
use App\Models\SeoPage;
use App\Models\SeoRegionModifier;
use App\Models\SeoServiceTemplate;
use App\Models\SpecialtySubtype;
use App\Models\UsLocation;
use App\Services\Seo\ListedPrices;
use App\Services\Seo\ServicePageSchema;
use App\Support\Seo\ServiceInASentence;
use App\Support\SiteHost;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The public page for a service in a city: written once from its template and the region, with the live count, prices and rating of the pros a customer can book.
 *
 * @phpstan-type DynamicData array{contractor_count: int, min_price: mixed, max_price: mixed, avg_price: mixed, avg_rating: float|null, review_count: int}
 */
final readonly class SeoContentService
{
    public function __construct(private ServicePageSchema $schema) {}

    public function getOrCreatePage(SpecialtySubtype $subtype, UsLocation $location, string $specialtySlug): ?SeoPage
    {
        $slug = $this->buildSlug($specialtySlug, $subtype, $location);
        $page = SeoPage::query()->where('slug', $slug)->first();

        return $page instanceof SeoPage && $page->status === 'published' ? $page : $this->generatePage($subtype, $location, $slug);
    }

    public function buildSlug(string $specialtySlug, SpecialtySubtype $subtype, UsLocation $location): string
    {
        return $specialtySlug.'/'.Str::slug($this->text($subtype->name)).'/'.$this->text($location->url_segment);
    }

    /**
     * What customers rated the businesses a customer can book for this service, or nothing: with no reviews there is no
     * rating, in the page or in the data search engines read. The page says whose they are; they are not only the town's.
     *
     * @return array{avg_rating: float|null, review_count: int}
     */
    public function ratingFor(SpecialtySubtype $subtype): array
    {
        $reviews = Review::query()->whereIn('reviewable_type', Review::companyTypes())->whereIn('reviewable_id', $this->bookableFor($subtype)->select('id'));
        $count = (clone $reviews)->count();
        $average = $reviews->avg('stars');

        return ['avg_rating' => $count > 0 && is_numeric($average) ? round((float) $average, 1) : null, 'review_count' => $count];
    }

    private function generatePage(SpecialtySubtype $subtype, UsLocation $location, string $slug): ?SeoPage
    {
        $template = SeoServiceTemplate::query()->where('specialty_subtype_id', $subtype->id)->first();
        if (! $template instanceof SeoServiceTemplate) {
            return null;
        }

        $city = $this->text($location->city);
        $state = $this->text($location->state_name);
        $dynamicData = $this->getDynamicData($subtype, $location);

        return SeoPage::query()->updateOrCreate(['slug' => $slug], [
            'specialty_subtype_id' => $subtype->id,
            'us_location_id' => $location->id,
            'title' => $template->renderTitle($city, $state),
            'meta_description' => $template->renderDescription($city, $state),
            'canonical_url' => SiteHost::url('/services/'.$slug),
            'content_body' => $this->assembleContent($template, SeoRegionModifier::forState($this->text($location->state_abbr)), $location, $subtype, $dynamicData),
            'json_ld' => $this->schema->of($subtype, $location, $template, $dynamicData),
            'status' => 'published',
            'generated_at' => now(),
        ]);
    }

    /** @return DynamicData */
    private function getDynamicData(SpecialtySubtype $subtype, UsLocation $location): array
    {
        $lat = is_numeric($location->latitude) ? (float) $location->latitude : 0.0;
        $lng = is_numeric($location->longitude) ? (float) $location->longitude : 0.0;
        // Pros a customer could book for this service within about 50 km.
        $contractors = $this->bookableFor($subtype)
            ->when($lat !== 0.0 && $lng !== 0.0, static fn (Builder $near): \Illuminate\Contracts\Database\Query\Builder => $near->whereBetween('latitude', [$lat - 0.45, $lat + 0.45])->whereBetween('longitude', [$lng - 0.55, $lng + 0.55]))
            ->count();
        // The prices those pros list for it, wherever they work.
        $pricing = ListingPackage::query()->whereIn('listing_id', Listing::query()->select('id')->whereIn('company_id', $this->bookableFor($subtype)->select('id')))
            ->selectRaw('MIN(price_min) as min_price, MAX(price_max) as max_price, AVG(price) as avg_price')->toBase()->first();

        return [
            'contractor_count' => $contractors,
            'min_price' => $pricing->min_price ?? null,
            'max_price' => $pricing->max_price ?? null,
            'avg_price' => $pricing->avg_price ?? null,
        ] + $this->ratingFor($subtype);
    }

    /** @return Builder<Company> */
    private function bookableFor(SpecialtySubtype $subtype): Builder
    {
        return Company::query()->bookable()->marketVisible()->whereIn('id', DB::table('company_specialty_subtype')->select('company_id')->where('specialty_subtype_id', $subtype->id));
    }

    /** @param DynamicData $dynamicData */
    private function assembleContent(SeoServiceTemplate $template, ?SeoRegionModifier $modifier, UsLocation $location, SpecialtySubtype $subtype, array $dynamicData): string
    {
        $city = $this->text($location->city);
        $state = $this->text($location->state_name);
        $service = $this->text($subtype->name);
        $fill = static fn (mixed $content): string => str_replace(['{city}', '{state}', '{service}'], [$city, $state, $service], is_string($content) ? $content : '');
        $sections = [$fill($template->content_intro)];
        if ($modifier instanceof SeoRegionModifier) {
            $sections[] = "<p>In {$state}, {$this->text($modifier->seasonal_factors)}</p>".($this->text($modifier->common_housing) === '' ? '' : "<p>{$this->text($modifier->common_housing)}</p>");
        }

        $sections[] = $dynamicData['contractor_count'] > 0
            ? "<p>Hometown Workforce currently has <strong>{$dynamicData['contractor_count']} verified {$service} professionals</strong> serving the {$city} area, ready to help with your project.</p>"
            : "<p>Hometown Workforce serves {$city}, {$state} and surrounding areas. Our team will connect you with a qualified {$service} professional for your project.</p>";
        $sections[] = $fill($template->content_what_to_expect);
        $sections[] = $fill($template->content_common_problems);
        $sections[] = $fill($template->content_pricing_context).(ListedPrices::given($dynamicData['min_price'], $dynamicData['max_price'])
            ? '<p>Pros on Hometown Workforce list prices for '.ServiceInASentence::of($service).' from <strong>$'.$this->text($dynamicData['min_price']).' to $'.$this->text($dynamicData['max_price']).'</strong>.</p>'
            : '');
        if ($modifier instanceof SeoRegionModifier && $this->text($modifier->regulatory_notes) !== '') {
            $sections[] = "<p><em>{$this->text($modifier->regulatory_notes)}</em></p>";
        }

        return implode("\n", $sections);
    }

    private function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}
