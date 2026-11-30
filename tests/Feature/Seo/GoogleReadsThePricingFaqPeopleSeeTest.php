<?php

declare(strict_types=1);

namespace Tests\Feature\Seo;

use App\Http\Support\SeoFor;
use App\Support\Offer;
use Tests\TestCase;

/**
 * The FAQ in the /pricing markup is the one on the page, question for question and word for word, as Google requires:
 * no questions the page never asks, no different answers.
 */
final class GoogleReadsThePricingFaqPeopleSeeTest extends TestCase
{
    public function test_the_pricing_faq_google_reads_is_the_one_on_the_page(): void
    {
        $page = (string) file_get_contents(resource_path('js/web/pages/landing-v2/PricingPageV2.tsx'));
        $list = substr($page, (int) strpos($page, 'const pricingFaqs'));
        $list = substr($list, 0, (int) strpos($list, '];'));
        preg_match_all('/q:\s*([`\'])(.*?)(?<!\\\\)\1,\s*a:\s*([`\'])(.*?)(?<!\\\\)\3,/s', $list, $pairs, PREG_SET_ORDER);
        $fill = fn (string $text): string => strtr(stripslashes($text), ['${FREE_UNTIL_LABEL}' => Offer::freeUntilLabel(), '${PRICE_LINE}' => Offer::priceSentence()]);
        $onThePage = array_map(fn (array $pair): array => [$fill($pair[2]), $fill($pair[4])], $pairs);

        $schema = collect($this->arr((SeoFor::pricing()['jsonLd'] ?? null)))->firstWhere('@type', 'FAQPage');
        $forGoogle = array_map(fn (mixed $item): array => [data_get($item, 'name'), data_get($item, 'acceptedAnswer.text')], $this->arr(data_get($schema, 'mainEntity')));

        $this->assertCount(9, $onThePage);
        $this->assertSame($onThePage, $forGoogle);
    }

    /** How it works gave Google four questions and answers the page never shows. */
    public function test_a_page_with_no_faq_gives_google_none(): void
    {
        $this->assertNull(collect($this->arr(data_get(SeoFor::howItWorks(), 'jsonLd')))->firstWhere('@type', 'FAQPage'));
    }
}
