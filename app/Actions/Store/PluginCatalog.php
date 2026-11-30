<?php

declare(strict_types=1);

namespace App\Actions\Store;

use App\Contracts\Entitlements\EntitlementResolverContract;
use App\Domain\Store\PluginAccess;
use App\Domain\Store\PluginRatings;
use App\Enums\Store\PluginInstallStatus;
use App\Enums\Store\PluginPricingModel;
use App\Http\Support\PlanOf;
use App\Models\Store\Plugin;
use App\Models\Store\PluginInstall;
use App\Models\Store\PluginRating;
use App\Models\User;

/**
 * The store as one pro sees it, in their language: the published plugins on a shelf, whether the pro holds the
 * right to each and whether it is turned on.
 *
 * @phpstan-type Card array{slug: string, category: string|null, name: string, tagline: string, description_md: string, pricing_model: string, monthly_price_cents: int, one_time_price_cents: int, ai_monthly_price_cents: int, sells_ai: bool, ai_entitled: bool, on_sale: bool, ai_on_sale: bool, currency: string, included_credits: int, entitled: bool, included: bool, plan: string|null, installed: bool, settings: array<string, mixed>|null, min_app_version: string|null, published_at: string|null, developer: string, rating: array{average: float, count: int}|null, my_rating: int|null}
 */
final readonly class PluginCatalog
{
    public function __construct(private EntitlementResolverContract $rights, private PluginAccess $access) {}

    /** @return list<Card> */
    public function execute(User $user, string $locale): array
    {
        $installs = PluginInstall::query()->where('user_id', $user->id)->where('status', PluginInstallStatus::Active)->get()->keyBy('plugin_id');
        $mine = PluginRating::query()->where('user_id', $user->id)->pluck('stars', 'plugin_id');
        $ratings = PluginRatings::all();
        $cards = [];
        foreach (Plugin::query()->listed()->with(['translations', 'developerAccount'])->get() as $plugin) {
            $text = $plugin->translation($locale);
            $install = $installs->get($plugin->id);
            $cards[] = [
                'slug' => $plugin->slug, 'category' => $plugin->category,
                'name' => $text->name ?? $plugin->slug, 'tagline' => $text->tagline ?? '', 'description_md' => $text->description_md ?? '',
                'pricing_model' => $plugin->pricing_model->value, 'monthly_price_cents' => $plugin->monthly_price_cents,
                // A one-time plugin: its price, and the monthly price of the AI sold on top of it.
                'one_time_price_cents' => $plugin->one_time_price_cents, 'ai_monthly_price_cents' => $plugin->ai_monthly_price_cents,
                'sells_ai' => $plugin->sellsAi(), 'ai_entitled' => $plugin->sellsAi() && $this->rights->has($user, $plugin->aiFeature()),
                // It has a price to pay on the web: without one the card says it is coming instead of a button that fails.
                'on_sale' => self::priced(match ($plugin->pricing_model) {
                    PluginPricingModel::Monthly => $plugin->stripe_price_id,
                    PluginPricingModel::OneTime => $plugin->stripe_one_time_price_id,
                    default => null,
                }),
                'ai_on_sale' => $plugin->sellsAi() && self::priced($plugin->stripe_ai_price_id),
                'currency' => $plugin->currency, 'included_credits' => $plugin->included_credits,
                'entitled' => $plugin->pricing_model === PluginPricingModel::Free || $this->rights->has($user, $plugin->feature())
                    || ($plugin->pricing_model === PluginPricingModel::Included && $this->access->planGives($user, $plugin)),
                // A plugin whose every feature the pro's plan already gives: nothing to buy, nothing to turn on.
                'included' => $plugin->pricing_model !== PluginPricingModel::Free && ! $this->rights->has($user, $plugin->feature()) && $this->access->planGives($user, $plugin),
                // The plan that holds a feature of the app shown on the shelf.
                'plan' => $plugin->pricing_model === PluginPricingModel::Included ? PlanOf::keys(array_values(array_filter((array) $plugin->feature_keys, is_string(...)))) : null,
                'installed' => $install instanceof PluginInstall, 'settings' => $install instanceof PluginInstall ? $install->settings : null,
                'min_app_version' => $plugin->min_app_version,
                'published_at' => $plugin->published_at?->toDateString(), 'developer' => $plugin->developerName(),
                'rating' => PluginRatings::shown($ratings, $plugin->id), 'my_rating' => $mine->has($plugin->id) ? (int) $mine->get($plugin->id) : null,
            ];
        }

        return $cards;
    }

    private static function priced(?string $stripePrice): bool
    {
        return is_string($stripePrice) && $stripePrice !== '';
    }
}
