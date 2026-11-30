<?php

declare(strict_types=1);

namespace Tests\Feature\Offer;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * /faq/plan, the page the pros read about the end of the giveaway; the admin side is in FreePeriodEmailsPageTest. The
 * price every public page quotes comes from config through the `hw-offer` meta tag, so setting OFFER_PRICE_AFTER needs
 * no rebuild of the React bundle.
 */
final class PlanPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_plan_faq_opens_for_anyone(): void
    {
        config(['offer.free_until' => '2026-12-01']);

        $this->get('/faq/plan')->assertOk()->assertSeeHtml('data-page="plan-faq"')->assertSeeHtml('<title>What happens on December 1 · Hometown Workforce</title>');
    }

    public function test_every_public_page_carries_the_date_and_prices_from_config(): void
    {
        config(['offer.free_until' => '2026-12-01', 'offer.price_after' => '$24.99 a month, or $239.99 a year']);

        foreach (['/pricing', '/faq/plan', '/about'] as $page) {
            $this->get($page)->assertOk()->assertSeeHtml('name="hw-offer" content="'.e((string) json_encode(['free_until' => 'December 1', 'price_after' => '$24.99 a month, or $239.99 a year', 'pro_price' => '$9.99 a month'])).'"');
        }
    }

    /** Google showed the pricing page as "After that, TBD." while the price was not set. */
    public function test_the_pricing_description_names_the_price_only_once_it_is_set(): void
    {
        config(['offer.free_until' => '2026-12-01', 'offer.price_after' => null]);
        $this->get('/pricing')->assertOk()->assertDontSeeHtml('After that, TBD')->assertSeeHtml('is $0 until December 1, with no credit card. No per-lead fees');

        config(['offer.price_after' => '$24.99 a month, or $239.99 a year']);
        $this->get('/pricing')->assertOk()->assertSeeHtml('After that, $24.99 a month, or $239.99 a year.');
    }
}
