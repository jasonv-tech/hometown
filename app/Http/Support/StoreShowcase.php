<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Enums\Store\PluginPricingModel;
use App\Domain\Store\PluginRatings;
use App\Enums\Store\PluginStatus;
use App\Models\Store\Plugin;

/**
 * What the public store at /store shows: the add-ons on sale, the plans' features on the same shelves, the ones being
 * finished, the ideas open to developers, and the questions a pro asks before turning one on. The page and Google's
 * FAQ read the same answers.
 */
final class StoreShowcase
{
    /** Built and waiting on a price or a partner; shown as coming, never as something to buy. */
    private const array COMING = ['google-reviews-sync'];

    /** How many requested plugins the store and the developers' page show before the link to all of them. */
    private const int TEASER = 9;

    /**
     * The webapp side of the mockup: plugins for the people who hire pros. None is built yet; each audience is shown
     * with the plugins it asked for, open for a developer to take.
     */
    private const array WEBAPP = [
        ['Property managers and landlords', 'Keep every unit\'s repairs, tenants and vendors in one place.', ['Tenant Portal', 'Property Inspection Pro', 'Make-Ready Checklist']],
        ['Realtors', 'Get a home ready to list, and price the repairs a buyer will ask for.', ['Listing Prep Estimator', 'Inspection Repair Quotes']],
        ['Investors and flippers', 'Price a rehab before you buy, and run the crews after.', ['Rehab Estimator', 'Draw Schedule']],
        ['Homeowners', 'Plan the upkeep, and keep the history of every job at the house.', ['Home Maintenance Planner', 'Home Service History']],
    ];

    private const array FAQ = [
        ['Do I need a plan to use the store?', 'No. The free add-ons and every business setup work on any account. A paid add-on is its own monthly subscription, and some are already part of the Pro and Workforce plans.'],
        ['Where do I turn an add-on on?', 'In your account, on the web or in the app: the same login, the same add-on. It shows up where you already work, the moment it is on.'],
        ['Can I cancel a paid add-on?', 'Yes, any time, with no fee. It stays on until the end of the month you paid for.'],
        ['What does a business setup change?', 'It fills in what is still empty: your trades, a starting hourly rate, your weekly hours, punch lists and the messages a business like yours sends. Nothing you already set is touched.'],
        ['Who builds the add-ons?', 'Hometown builds the first ones. Developers can build their own on the Business API, and every one is reviewed before it reaches the store.'],
    ];

    /**
     * @return array{plugins: list<array{slug: string, category: string, name: string, tagline: string, description: string, free: bool, once: bool, price_cents: int, ai_cents: int, currency: string, credits: int, plan: string|null, also_in: string|null, published_at: string|null, developer: string, rating: array{average: float, count: int}|null}>, coming: list<array{slug: string, name: string, tagline: string}>, faq: list<array{q: string, a: string}>, opportunities: list<array{name: string, text: string}>, requests_total: int, webapp: list<array{audience: string, text: string, ideas: list<string>}>}
     */
    public static function of(string $locale): array
    {
        $ratings = PluginRatings::all();
        $plugins = Plugin::query()->listed()->with(['translations', 'developerAccount'])->get()->map(static function (Plugin $plugin) use ($locale, $ratings): array {
            $text = $plugin->translation($locale);

            return [
                'slug' => $plugin->slug, 'category' => (string) $plugin->category, 'name' => $text->name ?? $plugin->slug,
                'tagline' => $text->tagline ?? '', 'description' => $text->description_md ?? '',
                'free' => $plugin->pricing_model === PluginPricingModel::Free,
                // A one-time plugin shows what it costs once, and the monthly price of its AI.
                'once' => $plugin->pricing_model === PluginPricingModel::OneTime,
                'price_cents' => $plugin->pricing_model === PluginPricingModel::OneTime ? $plugin->one_time_price_cents : $plugin->monthly_price_cents,
                'ai_cents' => $plugin->sellsAi() ? $plugin->ai_monthly_price_cents : 0,
                'currency' => $plugin->currency, 'credits' => $plugin->included_credits,
                'plan' => $plugin->pricing_model === PluginPricingModel::Included ? self::planOf($plugin) : null,
                // A tool of the plans sold on its own: the plan that also has it.
                'also_in' => $plugin->pricing_model === PluginPricingModel::OneTime && self::keysOf($plugin, withAi: true) !== [] ? PlanOf::keys(self::keysOf($plugin, withAi: true)) : null,
                'published_at' => $plugin->published_at?->toDateString(), 'developer' => $plugin->developerName(),
                'rating' => PluginRatings::shown($ratings, $plugin->id),
            ];
        });

        $coming = Plugin::query()->whereIn('slug', self::COMING)->where('status', PluginStatus::Draft)->with('translations')->orderBy('sort_order')->get()
            ->map(static function (Plugin $plugin) use ($locale): array {
                $text = $plugin->translation($locale);

                return ['slug' => $plugin->slug, 'name' => $text->name ?? $plugin->slug, 'tagline' => $text->tagline ?? ''];
            });

        return [
            'plugins' => array_values($plugins->all()),
            'coming' => array_values($coming->all()),
            'faq' => array_map(static fn (array $qa): array => ['q' => $qa[0], 'a' => $qa[1]], self::FAQ),
            'opportunities' => self::opportunities(),
            'requests_total' => RequestedPlugins::count(),
            'webapp' => self::webapp(),
        ];
    }

    /**
     * The first of the requested plugins nobody has built (ADR-E4-08); /requests lists them all.
     *
     * @return list<array{name: string, text: string}>
     */
    public static function opportunities(): array
    {
        return RequestedPlugins::teaser(self::TEASER);
    }

    /** @return list<array{audience: string, text: string, ideas: list<string>}> */
    public static function webapp(): array
    {
        return array_map(static fn (array $side): array => ['audience' => $side[0], 'text' => $side[1], 'ideas' => $side[2]], self::WEBAPP);
    }

    private static function planOf(Plugin $plugin): string
    {
        return PlanOf::keys(self::keysOf($plugin));
    }

    /**
     * The features it opens, with those of its AI when asked.
     *
     * @return list<string>
     */
    private static function keysOf(Plugin $plugin, bool $withAi = false): array
    {
        return array_values(array_filter([...(array) $plugin->feature_keys, ...($withAi ? (array) $plugin->ai_feature_keys : [])], is_string(...)));
    }
}
