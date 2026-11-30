<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Store\PluginStatus;
use App\Models\Store\Plugin;
use App\Support\Typed;
use Illuminate\Database\Seeder;

/**
 * The store's rows, by slug, so a second run changes nothing it does not own. Photo Estimate AI opens at
 * the price Abraham set on 20 October; Material List AI stays a draft until listing materials is its own feature
 * (today it comes inside every photo estimate). The bundles exist so the resolver expands their keys.
 *
 * Jason, 7-nov: every tool of the app is a plugin a pro adds to the home, and the tools of the plans are sold on their
 * own, once, with their AI as a monthly charge on top. The everyday ones are free; the prices are the ones proposed
 * to Jason and stay the owner's to change in the panel. They reach app 1.7.0, the first that shows a one-time price.
 */
final class PluginSeeder extends Seeder
{
    public function run(): void
    {
        $tier1 = array_map(Typed::string(...), config()->array('capabilities.tier1'));
        $tier2 = array_map(Typed::string(...), config()->array('capabilities.tier2'));
        $rows = [
            ['bundle-productivity', null, 'bundle', $tier1, 'free', 0, 0, PluginStatus::Published],
            ['bundle-workforce', null, 'bundle', [...$tier1, ...$tier2], 'free', 0, 0, PluginStatus::Published],
            ['bundle-all-addons', null, 'bundle', ['plugin.photo-estimate-ai', 'plugin.material-list-ai', 'estimator.photo', 'materials.list'], 'monthly', 1999, 1000, PluginStatus::Draft],
            ['photo-estimate-ai', 'Estimates & Pricing', 'feature', ['estimator.photo'], 'monthly', 499, 600, PluginStatus::Published],
            ['material-list-ai', 'AI & Automation', 'feature', ['materials.list'], 'monthly', 999, 400, PluginStatus::Draft],
            ['estimate-templates', 'Estimates & Pricing', 'config', ['estimate.templates'], 'free', 0, 0, PluginStatus::Published],
            ['google-reviews-sync', 'Reviews & Reputation', 'integration', ['reviews.google_sync'], 'free', 0, 0, PluginStatus::Draft],
            ['biab-lawn-care', 'Business-in-a-Box', 'config', [], 'free', 0, 0, PluginStatus::Published],
            ['biab-cleaning', 'Business-in-a-Box', 'config', [], 'free', 0, 0, PluginStatus::Published],
            ['biab-pool-service', 'Business-in-a-Box', 'config', [], 'free', 0, 0, PluginStatus::Published],
            ['biab-mobile-mechanic', 'Business-in-a-Box', 'config', [], 'free', 0, 0, PluginStatus::Published],
            // The everyday tools, free: a pro adds them to the home.
            ['customers', 'Core Business', 'feature', ['home.basic'], 'free', 0, 0, PluginStatus::Published],
            ['quotes', 'Core Business', 'feature', ['home.basic'], 'free', 0, 0, PluginStatus::Published],
            ['invoices', 'Core Business', 'feature', ['home.basic'], 'free', 0, 0, PluginStatus::Published],
            ['schedule', 'Core Business', 'feature', ['calendar.basic'], 'free', 0, 0, PluginStatus::Published],
            ['review-requests', 'Reviews & Reputation', 'feature', ['home.basic'], 'free', 0, 0, PluginStatus::Published],
            ['before-and-after', 'Leads & Marketing', 'feature', ['social.basic'], 'free', 0, 0, PluginStatus::Published],
            // The plans' tools sold on their own: once, and the AI by the month on top [once, AI a month, AI features].
            ['mileage-log', 'Accounting & Taxes', 'feature', ['mileage.log'], 'one_time', 0, 0, PluginStatus::Published, 299, 0, []],
            ['earnings-tracker', 'Accounting & Taxes', 'feature', ['earnings.view'], 'one_time', 0, 0, PluginStatus::Published, 499, 0, []],
            ['receipt-scanner', 'Accounting & Taxes', 'feature', [], 'one_time', 0, 0, PluginStatus::Published, 199, 199, ['receipt.parse']],
            ['how-to-guides', 'AI & Automation', 'feature', [], 'one_time', 0, 0, PluginStatus::Published, 199, 299, ['job.guide']],
            ['prospects', 'Leads & Marketing', 'feature', [], 'one_time', 0, 0, PluginStatus::Published, 299, 499, ['prospects.search']],
            // A feature only the plans hold, on the shelf so a pro finds it where the store is (ADR-E4-08).
            ['materials-and-prices', 'Materials & Equipment', 'feature', ['estimator.photo'], 'included', 0, 0, PluginStatus::Published],
        ];

        foreach ($rows as $order => $row) {
            [$slug, $category, $kind, $keys, $model, $cents, $credits, $status] = $row;
            [$once, $aiCents, $aiKeys] = [$row[8] ?? 0, $row[9] ?? 0, $row[10] ?? []];
            $minApp = $this->minAppOf($slug, $model);
            $pricing = ['model' => $model, 'monthly_price_cents' => $cents, 'currency' => 'USD', 'included_credits' => $credits];
            if ($model === 'one_time') {
                $pricing = [...$pricing, 'one_time_price_cents' => $once, 'ai_monthly_price_cents' => $aiCents, 'ai_feature_keys' => $aiKeys];
            }

            $manifest = [
                'handle' => $slug, 'version' => '1.0.0', 'platform' => 'pro_app', 'category' => $category, 'activation_kind' => $kind,
                'feature_keys' => $keys, 'pricing' => $pricing, 'publisher' => 'Hometown', 'min_app_version' => $minApp,
            ];
            $existing = Plugin::query()->withTrashed()->where('slug', $slug)->first();
            Plugin::query()->updateOrCreate(['slug' => $slug], [
                'category' => $category, 'activation_kind' => $kind, 'feature_keys' => $keys, 'ai_feature_keys' => $aiKeys === [] ? null : $aiKeys,
                'manifest' => $manifest, 'pricing_model' => $model, 'currency' => 'USD',
                ...$this->priceKept($existing, $model, ['monthly_price_cents' => $cents, 'included_credits' => $credits, 'one_time_price_cents' => $once, 'ai_monthly_price_cents' => $aiCents]),
                'revenuecat_entitlement_id' => $this->entitlementOf($slug, $kind, $model),
                'is_first_party' => true, 'version' => '1.0.0', 'min_app_version' => $minApp, 'sort_order' => $order,
                ...$this->statusKept($existing, $status),
            ]);
        }
    }

    private function entitlementOf(string $slug, string $kind, string $model): ?string
    {
        if ($model !== 'monthly') {
            return null;
        }

        return $kind === 'bundle' ? 'bundle.all-addons' : 'plugin.'.$slug;
    }

    /**
     * The prices and credits of a plugin already on sale under the same model are the owner's to change in the panel,
     * not this seeder's; a plugin that changes how it is sold starts from the seeded prices.
     *
     * @param  array{monthly_price_cents: int, included_credits: int, one_time_price_cents: int, ai_monthly_price_cents: int}  $seeded
     * @return array{monthly_price_cents: int, included_credits: int, one_time_price_cents: int, ai_monthly_price_cents: int}
     */
    private function priceKept(?Plugin $existing, string $model, array $seeded): array
    {
        if (! $existing instanceof Plugin || $existing->status === PluginStatus::Draft || $existing->pricing_model->value !== $model) {
            return $seeded;
        }

        return [
            'monthly_price_cents' => $existing->monthly_price_cents, 'included_credits' => $existing->included_credits,
            'one_time_price_cents' => $existing->one_time_price_cents, 'ai_monthly_price_cents' => $existing->ai_monthly_price_cents,
        ];
    }

    /**
     * The first app that shows it right: a plan's feature reads as free before 1.6.2, and a one-time price and the
     * tools that go on the home need 1.7.0.
     */
    private function minAppOf(string $slug, string $model): string
    {
        return match (true) {
            $model === 'one_time' || in_array($slug, ['customers', 'quotes', 'invoices', 'schedule'], true) => '1.7.0',
            $model === 'included' => '1.6.2',
            default => '1.5.0',
        };
    }

    /**
     * A price the owner set, or a plugin the team published, is not put back to a draft.
     *
     * @return array{status: PluginStatus, published_at: mixed}
     */
    private function statusKept(?Plugin $existing, PluginStatus $status): array
    {
        return [
            'status' => $existing instanceof Plugin && $existing->status !== PluginStatus::Draft ? $existing->status : $status,
            'published_at' => $status === PluginStatus::Published ? ($existing->published_at ?? now()) : $existing?->published_at,
        ];
    }
}
