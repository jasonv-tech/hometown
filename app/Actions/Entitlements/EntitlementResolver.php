<?php

declare(strict_types=1);

namespace App\Actions\Entitlements;

use App\Contracts\Entitlements\EntitlementResolverContract;
use App\Enums\Entitlements\EntitlementSource;
use App\Enums\Store\PluginStatus;
use App\Models\Entitlement;
use App\Models\Store\Plugin;
use App\Models\User;
use App\Support\Offer;
use App\Support\Typed;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * A feature is open when a current row grants it or a plugin or bundle that expands to it, when it is a free key or a
 * portal panel, or while the launch giveaway lasts for a feature of the two subscription bundles; and the team has not
 * switched it off for the account.
 */
final readonly class EntitlementResolver implements EntitlementResolverContract
{
    #[Override]
    public function has(Model $subject, string $feature): bool
    {
        return in_array($feature, $this->featuresFor($subject), true);
    }

    #[Override]
    public function featuresFor(Model $subject): array
    {
        $rows = $this->rows($subject);
        $off = [];
        foreach ($rows as $row) {
            if ($row->source === EntitlementSource::AdminOff) {
                $off[] = $row->feature;
            }
        }

        return array_values(array_diff($this->granted($subject, $rows, withSwitches: true), $off));
    }

    /**
     * What the account has from its plan alone: its subscriptions, trials, plugins and grants, without the team's
     * per-feature switches. The panel's checklist starts from this.
     *
     * @return list<string>
     */
    #[Override]
    public function planFeaturesFor(Model $subject): array
    {
        return $this->granted($subject, $this->rows($subject), withSwitches: false);
    }

    /**
     * @param  list<Entitlement>  $rows  the subject's current rows
     * @return list<string>
     */
    private function granted(Model $subject, array $rows, bool $withSwitches): array
    {
        $features = self::freeKeys();
        if ($subject instanceof User && Offer::isFree() && ! $subject->offer_exempt) {
            $features = [...$features, ...self::expand('bundle.productivity'), ...self::expand('bundle.workforce')];
        }

        foreach ($rows as $row) {
            if ($row->source !== EntitlementSource::AdminOff && ($withSwitches || ! FeatureSwitch::isSwitch($row))) {
                $features = [...$features, ...self::expand($row->feature)];
            }
        }

        return array_values(array_unique($features));
    }

    /** @return list<string> the feature and all it grants, through bundles and plugins */
    public static function expand(string $feature): array
    {
        $expands = [...self::catalog(), ...config()->array('capabilities.expands')];
        $features = [$feature];
        foreach ((array) ($expands[$feature] ?? []) as $granted) {
            $granted = Typed::string($granted);
            $features = str_starts_with($granted, '@')
                ? [...$features, ...array_map(Typed::string(...), config()->array('capabilities.'.substr($granted, 1)))]
                : [...$features, ...self::expand($granted)];
        }

        return array_values(array_unique($features));
    }

    /** @return array<string, list<string>> what each plugin and bundle of the catalog grants, read once per request */
    private static function catalog(): array
    {
        return once(static function (): array {
            $grants = [];
            foreach (Plugin::query()->where('status', '!=', PluginStatus::Retired)->get(['slug', 'activation_kind', 'feature_keys', 'ai_feature_keys']) as $plugin) {
                $grants[$plugin->feature()] = $plugin->feature_keys;
                // The AI of a one-time plugin is its own right, paid by the month.
                if ($plugin->ai_feature_keys !== null && $plugin->ai_feature_keys !== []) {
                    $grants[$plugin->aiFeature()] = $plugin->ai_feature_keys;
                }
            }

            return $grants;
        });
    }

    /** @return list<string> the keys every account has: the free ones and the portal's panels */
    public static function freeKeys(): array
    {
        return [
            ...array_map(Typed::string(...), config()->array('capabilities.free_keys')),
            ...array_map(Typed::string(...), array_keys(config()->array('capabilities.panels'))),
        ];
    }

    /** @return list<Entitlement> */
    private function rows(Model $subject): array
    {
        return array_values(Entitlement::query()->heldBy($subject)->current()->get(['feature', 'source', 'source_ref'])->all());
    }
}
