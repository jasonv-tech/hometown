<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Services\App\JobShowcase;
use App\Support\Contact;
use App\Support\Offer;
use Illuminate\Support\Facades\URL;

/** What each public page tells search engines and link previews: title, description, canonical address and its structured data. */
final class SeoFor
{
    private const string SITE_NAME = 'Hometown Workforce';

    private const string DEFAULT_OG_IMAGE = '/images/og-default.jpg';

    private const string TWITTER_HANDLE = '@hometownworkforce';

    /** @return array<string, mixed> */
    public static function home(): array
    {
        return self::build(
            page: 'public-chat',
            title: 'Hometown Workforce · Local home-service pros, verified by our team',
            // The first sentence is the owner's own line from the page's hero, with "and" for its ampersand.
            description: 'Take a picture of your problem and in seconds get an estimated price and start times to choose from. Local pros, each verified by our team.',
            path: '/',
            jsonLd: [self::organization(), self::website(), self::localBusiness()],
        );
    }

    /** @return array<string, mixed> */
    public static function about(): array
    {
        return self::build(
            page: 'about-v2',
            title: 'About · The platform built for solo home-service pros',
            description: 'We built a platform the solo pro actually needed. Real local pros, organized scheduling, and a network that keeps the jobs flowing. No leads to chase, no ads to buy.',
            path: '/about',
            jsonLd: [self::organization(), self::breadcrumbs([['About', '/about']])],
        );
    }

    /** @return array<string, mixed> */
    public static function howItWorks(): array
    {
        return self::build(
            page: 'how-it-works-v2',
            title: 'How It Works · Scheduling, CRM and a contractor network',
            description: 'For contractors: sign up free, get verified, set your hours, get jobs that fit, pass overflow to the network. For homeowners: snap a photo, describe what you need, confirm a verified pro.',
            path: '/how-it-works',
            // No FAQ: what Google reads as the page's answers has to be on the page, and this one has none.
            jsonLd: [self::breadcrumbs([['How It Works', '/how-it-works']])],
        );
    }

    /** @return array<string, mixed> */
    public static function showcase(): array
    {
        $seo = self::build(
            page: 'showcase',
            title: 'Finished jobs and what they cost · Hometown Workforce',
            description: 'Jobs finished by pros on Hometown Workforce: before and after photos, what the work cost, and the state it was done in.',
            path: '/work',
            jsonLd: [self::breadcrumbs([['Finished jobs', '/work']])],
        );
        // The menu links the wall once it has work on it; until then search engines leave it out too.
        if (! resolve(JobShowcase::class)->wallHasWork()) {
            $seo['robots'] = 'noindex, follow';
        }

        return $seo;
    }

    /** @return array<string, mixed> */
    public static function contact(): array
    {
        return self::build(
            page: 'contact-v2',
            title: 'Contact · Hometown Workforce',
            description: 'Questions about the app, your account or a job? Write to the Hometown Workforce team or call '.Contact::PHONE.'.',
            path: '/contact',
            jsonLd: [self::breadcrumbs([['Contact', '/contact']])],
        );
    }

    /** @return array<string, mixed> */
    public static function pricing(): array
    {
        return self::build(
            page: 'pricing-v2',
            title: 'Pricing · Every tool free until '.Offer::freeUntilLabel().'. No credit card.',
            // The price after the free period is said only once it is set, so the description never reads "TBD".
            description: 'Every Workforce tool, with unlimited bookings and referrals, is $0 until '.Offer::freeUntilLabel().', with no credit card.'
                .(Offer::priceKnown() ? ' After that, '.Offer::priceAfter().'.' : '')
                .' No per-lead fees and no cut of your jobs.',
            path: '/pricing',
            jsonLd: [self::breadcrumbs([['Pricing', '/pricing']]), self::pricingFaq()],
        );
    }

    /**
     * The store: its add-ons as a list of products Google can read, and the same answers the page shows.
     *
     * @param  array{plugins: list<array{slug: string, name: string, tagline: string, free: bool, price_cents: int, currency: string, plan: string|null, rating: array{average: float, count: int}|null}>, faq: list<array{q: string, a: string}>}  $store
     * @return array<string, mixed>
     */
    public static function store(array $store): array
    {
        return self::build(
            page: 'store',
            title: 'Store · Add-ons for your service business · Hometown Workforce',
            description: 'Photo estimates, quote templates and one-step business setups for lawn care, cleaning, pool service and mobile mechanics. Turn them on from the account you already use.',
            path: '/store',
            jsonLd: [
                self::breadcrumbs([['Store', '/store']]),
                [
                    '@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => 'Hometown Workforce add-ons',
                    'itemListElement' => array_map(static fn (array $plugin, int $i): array => [
                        '@type' => 'ListItem', 'position' => $i + 1,
                        'item' => [
                            '@type' => 'SoftwareApplication', 'name' => $plugin['name'], 'description' => $plugin['tagline'],
                            'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'iOS, Android, Web',
                            'offers' => ['@type' => 'Offer', 'price' => number_format($plugin['free'] || $plugin['plan'] !== null ? 0 : $plugin['price_cents'] / 100, 2, '.', ''), 'priceCurrency' => $plugin['currency']],
                        ] + ($plugin['rating'] === null ? [] : ['aggregateRating' => ['@type' => 'AggregateRating', 'ratingValue' => $plugin['rating']['average'], 'ratingCount' => $plugin['rating']['count'], 'bestRating' => 5]]),
                    ], $store['plugins'], array_keys($store['plugins'])),
                ],
                self::faq(array_map(static fn (array $qa): array => [$qa['q'], $qa['a']], $store['faq'])),
            ],
        );
    }

    /** @return array<string, mixed> */
    public static function developers(): array
    {
        return self::build(
            page: 'developers',
            title: 'Developers · Build plugins for the self-employed · Hometown Workforce',
            description: 'Build a plugin for the pros who run their own business, or for homeowners, landlords and realtors. You keep 85% of every sale.',
            path: '/developers',
            jsonLd: [self::breadcrumbs([['Developers', '/developers']])],
        );
    }

    /** @return array<string, mixed> */
    public static function requests(int $count): array
    {
        return self::build(
            page: 'requests',
            title: 'Requested apps and plugins · Hometown Workforce',
            description: "{$count} apps and plugins that pros, homeowners and property managers asked for. Pick one, build it, and it reaches everyone on Hometown.",
            path: '/requests',
            jsonLd: [self::breadcrumbs([['Developers', '/developers'], ['Requested apps and plugins', '/requests']])],
        );
    }

    /**
     * One request's own page.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public static function request(array $row): array
    {
        $name = \App\Support\Typed::string($row['name'] ?? '');
        $slug = \App\Support\Typed::string($row['slug'] ?? '');
        $who = ($row['side'] ?? '') === 'pros' ? 'pros' : 'homeowners and property managers';

        return self::build(
            page: 'request-detail',
            title: "{$name}, requested by {$who} · Hometown Workforce",
            description: \Illuminate\Support\Str::limit(\App\Support\Typed::string($row['text'] ?? ''), 150).' Build it on Hometown and keep 85% of every sale.',
            path: '/requests/'.$slug,
            jsonLd: [self::breadcrumbs([['Developers', '/developers'], ['Requested apps and plugins', '/requests'], [$name, '/requests/'.$slug]])],
        );
    }

    /** @return array<string, mixed> */
    public static function planFaq(): array
    {
        // The page is about the December 1 cut; lib/offer.ts falls back to the same day.
        $date = Offer::freeUntilLabel() !== '' ? Offer::freeUntilLabel() : 'December 1';

        return self::build(
            page: 'plan-faq',
            title: "What happens on {$date} · Hometown Workforce",
            description: "Hometown Workforce is free for pros until {$date}. See what changes on that date and how to choose a plan.",
            path: '/faq/plan',
            jsonLd: [self::breadcrumbs([['Pricing', '/pricing'], ['What happens on '.$date, '/faq/plan']])],
        );
    }

    /**
     * @param  list<array<string, mixed>>  $jsonLd
     * @return array<string, mixed>
     */
    private static function build(string $page, string $title, string $description, string $path, array $jsonLd = []): array
    {
        $canonical = URL::to($path);
        $image = URL::to(self::DEFAULT_OG_IMAGE);

        return [
            'page' => $page,
            'title' => $title,
            'description' => $description,
            'canonical' => $canonical,
            'robots' => 'index, follow, max-image-preview:large',
            'og' => [
                'title' => $title,
                'description' => $description,
                'url' => $canonical,
                'image' => $image,
                'site_name' => self::SITE_NAME,
                'type' => 'website',
                'locale' => 'en_US',
            ],
            'twitter' => [
                'card' => 'summary_large_image',
                'site' => self::TWITTER_HANDLE,
                'title' => $title,
                'description' => $description,
                'image' => $image,
            ],
            'jsonLd' => $jsonLd,
        ];
    }

    /** @return array<string, mixed> */
    private static function organization(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => self::SITE_NAME,
            'url' => URL::to('/'),
            'logo' => URL::to('/images/title.png'),
            'sameAs' => [
                'https://x.com/hometownworkforce',
                'https://www.facebook.com/hometownworkforce',
                'https://www.instagram.com/hometownworkforce',
            ],
            'contactPoint' => [
                '@type' => 'ContactPoint',
                'contactType' => 'customer support',
                'url' => URL::to('/contact'),
                'availableLanguage' => ['English'],
            ],
        ];
    }

    /** @return array<string, string|array<string, string>> the site's own schema.org node, with its search box */
    private static function website(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => self::SITE_NAME,
            'url' => URL::to('/'),
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => URL::to('/?q={search_term_string}'),
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }

    /** @return array<string, string|array<string, string>> the business behind the site, as schema.org reads one */
    private static function localBusiness(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'LocalBusiness',
            'name' => self::SITE_NAME,
            'url' => URL::to('/'),
            'image' => URL::to('/images/title.png'),
            'description' => 'Marketplace connecting homeowners with verified local contractors for home services.',
            'priceRange' => '$$',
            'areaServed' => [
                '@type' => 'Country',
                'name' => 'United States',
            ],
        ];
    }

    /**
     * @param  list<array{0: string, 1: string}>  $crumbs  name and path, after Home
     * @return array<string, mixed>
     */
    private static function breadcrumbs(array $crumbs): array
    {
        $items = [[
            '@type' => 'ListItem',
            'position' => 1,
            'name' => 'Home',
            'item' => URL::to('/'),
        ]];

        foreach ($crumbs as $i => [$name, $path]) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => $i + 2,
                'name' => $name,
                'item' => URL::to($path),
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $items,
        ];
    }

    /**
     * The pricing page's own questions and answers, word for word: Google wants
     * the FAQ it reads to be the one people see (PricingPageV2.tsx, pricingFaqs).
     *
     * @return array<string, mixed>
     */
    private static function pricingFaq(): array
    {
        $until = Offer::freeUntilLabel();

        return self::faq([
            ["What happens after {$until}?", 'The free tools stay free. The tools that need a plan pause until you choose one in the app. '.Offer::priceSentence().' Every plan starts with a 7-day free trial, and nobody is charged without choosing a plan. Cancel anytime, no fee.'],
            ['Do I need a credit card today?', "No. There is no card to enter. From {$until} you choose a plan in the app, and only if you want the tools that need one."],
            ['Do you charge per job, per lead, or per booking?', 'No. The plan is the only thing you pay. Bookings, referrals, customers and the CRM carry no extra fees.'],
            ['Do homeowners pay anything?', 'No. Homeowners never pay a platform fee. They pay the pro directly for the agreed price.'],
            ['Can I cancel mid-month?', "Yes. There is no contract and no lock-in. You can cancel at any time and you'll still have full access until the end of your billing period."],
            ['Refund policy?', 'Plans are billed by the App Store or Google Play, so refunds follow their rules. Ask them there.'],
            ['What about the "2 pros per trade per area" rule?', 'We approve at most two pros per trade in each service area, so the work is not spread thin.'],
            ['Can I use Hometown alongside Jobber or Housecall Pro?', 'Yes. There is no contract and nothing to move over. Try it next to what you use today and keep what works.'],
            ['Do you take a cut of my jobs?', "No. Every dollar of the job goes to you. The subscription is the only money we take, and until {$until} it is nothing."],
        ]);
    }

    /**
     * @param  list<array{0: string, 1: string}>  $qas  question and answer
     * @return array<string, mixed>
     */
    private static function faq(array $qas): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(static fn (array $qa): array => [
                '@type' => 'Question',
                'name' => $qa[0],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $qa[1],
                ],
            ], $qas),
        ];
    }
}
