<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\SeoServiceTemplate;
use App\Models\Specialty;
use App\Models\SpecialtySubtype;
use App\Models\UsLocation;
use App\Support\SiteHost;
use Illuminate\Support\Str;

/**
 * The structured data a service page carries for search engines: the business, the service and where, its questions,
 * and the trail back home.
 */
final class ServicePageSchema
{
    /**
     * @param  array{min_price: mixed, max_price: mixed, avg_rating: float|null, review_count: int, ...}  $dynamicData
     * @return list<array<string, mixed>>
     */
    public function of(SpecialtySubtype $subtype, UsLocation $location, SeoServiceTemplate $template, array $dynamicData): array
    {
        $home = config()->string('app.url');
        $trade = $this->tradeOf($subtype);
        $schemas = [
            ['@context' => 'https://schema.org', '@type' => 'Organization', 'name' => 'Hometown Workforce', 'url' => $home, 'logo' => $home.'/images/logo.png'],
            $this->business($subtype, $location, $trade, $dynamicData),
        ];
        $faq = $this->faq($template, $location, $this->text($subtype->name));
        if ($faq !== []) {
            $schemas[] = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $faq];
        }

        $schemas[] = $this->breadcrumbs($subtype, $location, $trade);

        return $schemas;
    }

    /**
     * @param  array{min_price: mixed, max_price: mixed, avg_rating: float|null, review_count: int, ...}  $dynamicData
     * @return array<string, mixed>
     */
    private function business(SpecialtySubtype $subtype, UsLocation $location, string $trade, array $dynamicData): array
    {
        $service = $this->text($subtype->name);
        $where = $this->text($location->city);
        $business = [
            '@context' => 'https://schema.org', '@type' => 'LocalBusiness', 'name' => 'Hometown Workforce',
            'description' => "{$service} services in {$where}, {$this->text($location->state_name)}",
            'url' => SiteHost::url('/services/'.Str::slug($trade === '' ? 'services' : $trade).'/'.Str::slug($service).'/'.$this->text($location->url_segment)),
            'areaServed' => ['@type' => 'City', 'name' => $where, 'addressRegion' => $location->state_abbr],
            'hasOfferCatalog' => ['@type' => 'OfferCatalog', 'name' => "{$service} Services", 'itemListElement' => [
                ['@type' => 'Offer', 'itemOffered' => ['@type' => 'Service', 'name' => $service, 'areaServed' => $where.', '.$this->text($location->state_abbr)]],
            ]],
        ];
        if (ListedPrices::given($dynamicData['min_price'], $dynamicData['max_price'])) {
            $business['priceRange'] = '$'.$this->text($dynamicData['min_price']).' - $'.$this->text($dynamicData['max_price']);
        }

        // A rating only when customers gave one.
        if ($dynamicData['review_count'] > 0) {
            $business['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => (string) $dynamicData['avg_rating'], 'reviewCount' => (string) $dynamicData['review_count'], 'bestRating' => '5'];
        }

        return $business;
    }

    /** @return list<array<string, mixed>> */
    private function faq(SeoServiceTemplate $template, UsLocation $location, string $service): array
    {
        $fill = [$this->text($location->city), $this->text($location->state_name), $service];
        $items = [];
        foreach (is_array($template->content_faq) ? $template->content_faq : [] as $faq) {
            if (is_array($faq) && is_string($faq['question'] ?? null) && is_string($faq['answer'] ?? null)) {
                $items[] = ['@type' => 'Question', 'name' => str_replace(['{city}', '{state}', '{service}'], $fill, $faq['question']), 'acceptedAnswer' => [
                    '@type' => 'Answer', 'text' => str_replace(['{city}', '{state}', '{service}'], $fill, $faq['answer']),
                ]];
            }
        }

        return $items;
    }

    /** @return array<string, mixed> */
    private function breadcrumbs(SpecialtySubtype $subtype, UsLocation $location, string $trade): array
    {
        $service = $this->text($subtype->name);
        $category = $trade === '' ? 'Services' : $trade;
        $categorySlug = Str::slug($category);

        return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => config()->string('app.url')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Services', 'item' => SiteHost::url('/services')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $category, 'item' => SiteHost::url("/services/{$categorySlug}")],
            ['@type' => 'ListItem', 'position' => 4, 'name' => $service, 'item' => SiteHost::url("/services/{$categorySlug}/".Str::slug($service))],
            ['@type' => 'ListItem', 'position' => 5, 'name' => "{$service} in {$this->text($location->city)}, {$this->text($location->state_abbr)}"],
        ]];
    }

    private function tradeOf(SpecialtySubtype $subtype): string
    {
        $specialty = $subtype->getRelationValue('specialty');

        return $specialty instanceof Specialty ? $this->text($specialty->name) : '';
    }

    private function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}
