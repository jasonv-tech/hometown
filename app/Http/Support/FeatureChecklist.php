<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Actions\Entitlements\AdminPlan;
use App\Actions\Entitlements\EntitlementResolver;
use App\Contracts\Entitlements\EntitlementResolverContract;
use App\Models\User;
use App\Support\Typed;

/**
 * A pro's panels and app features as the admin's checklist shows them: each one on or off now, and whether the plan
 * brings it, so a box that differs from its plan reads as the team's switch.
 *
 * @phpstan-type Entry array{key: string, label: string}
 * @phpstan-type Item array{key: string, label: string, on: bool, in_plan: bool}
 */
final readonly class FeatureChecklist
{
    public function __construct(private EntitlementResolverContract $resolver) {}

    /** @return array{plan: string, plans: list<string>, groups: list<array{label: string, items: list<Item>}>} */
    public function of(User $pro): array
    {
        $on = $this->resolver->featuresFor($pro);
        $inPlan = $this->resolver->planFeaturesFor($pro);
        $groups = [];
        foreach ($this->template() as $group) {
            $groups[] = ['label' => $group['label'], 'items' => array_map(static fn (array $entry): array => [
                ...$entry,
                'on' => in_array($entry['key'], $on, true),
                'in_plan' => in_array($entry['key'], $inPlan, true),
            ], $group['items'])];
        }

        return ['plan' => AdminPlan::of($pro), 'plans' => array_keys(AdminPlan::BUNDLES), 'groups' => $groups];
    }

    /** @return list<array{label: string, items: list<Entry>}> the boxes, grouped, before any account is read */
    public function template(): array
    {
        $labels = config()->array('capabilities.feature_labels');
        $features = static fn (array $keys): array => array_values(array_map(
            static fn (mixed $key): array => ['key' => Typed::string($key), 'label' => Typed::string($labels[Typed::string($key)] ?? $key)],
            $keys,
        ));
        $panels = [];
        foreach (config()->array('capabilities.panels') as $key => $panel) {
            $panels[] = ['key' => Typed::string($key), 'label' => Typed::string(data_get($panel, 'label'))];
        }

        return [
            ['label' => 'Portal panels', 'items' => $panels],
            ['label' => 'App, Pro plan', 'items' => $features(config()->array('capabilities.tier1'))],
            ['label' => 'App, Workforce plan', 'items' => $features(config()->array('capabilities.tier2'))],
            ['label' => 'Add-ons', 'items' => $features(['materials.list'])],
        ];
    }

    /** @return list<string> every key the checklist can switch: the portal's panels and the app's features */
    public static function keys(): array
    {
        return array_map(Typed::string(...), [...array_keys(config()->array('capabilities.panels')), ...array_keys(config()->array('capabilities.feature_labels'))]);
    }

    /**
     * What each plan the panel offers turns on, so the new-contractor form checks the boxes as the plan changes. The
     * launch giveaway opens both bundles to everyone while it lasts; the form says so beside the plan.
     *
     * @return array<string, list<string>>
     */
    public static function byPlan(): array
    {
        $panels = array_map(Typed::string(...), array_keys(config()->array('capabilities.panels')));
        $bundle = static fn (string $bundle): array => array_values(array_intersect(self::keys(), EntitlementResolver::expand($bundle)));

        return [
            'free' => $panels,
            'pro' => [...$panels, ...$bundle('bundle.productivity')],
            'workforce' => [...$panels, ...$bundle('bundle.workforce')],
        ];
    }
}
