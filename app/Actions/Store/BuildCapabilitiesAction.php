<?php

declare(strict_types=1);

namespace App\Actions\Store;

use App\Domain\Home\HomeTiles;
use App\Actions\Credits\ReadContractorCreditsAction;
use App\Actions\Entitlements\EntitlementResolver;
use App\Contracts\Entitlements\EntitlementResolverContract;
use App\Enums\Store\PluginInstallStatus;
use App\Models\Company;
use App\Models\Entitlement;
use App\Models\Google\GoogleBusinessConnection;
use App\Models\Google\GoogleRatingSnapshot;
use App\Models\Store\PluginInstall;
use App\Models\User;
use App\Services\App\MapsService;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Facades\Cache;

/**
 * What the app may show and do for one pro, decided on the server: each open feature with its end and source,
 * the edition's settings, the store's texts and the credits. Cached for an hour under the pro's capabilities
 * version, so any change to a right or an install is read at once.
 *
 * @phpstan-type Capabilities array{version: int, tier1_active: bool, tier2_active: bool, is_subscriber: bool, free_until: string|null, features: array<string, array{until: string|null, source: string}>, config: array<string, mixed>, texts: array<string, string>, credits: array{balance: int, next_expiry: string|null}}
 */
final readonly class BuildCapabilitiesAction
{
    public function __construct(private EntitlementResolverContract $rights, private MapsService $maps, private ReadContractorCreditsAction $credits) {}

    /** @return Capabilities */
    public function execute(User $user, string $platform, string $locale): array
    {
        $key = 'capabilities:'.$user->id.':'.$user->capabilities_version.':'.$platform.':'.$locale;

        return Cache::remember($key, now()->addHour(), fn (): array => $this->build($user, $platform, $locale));
    }

    /** @return Capabilities */
    private function build(User $user, string $platform, string $locale): array
    {
        $credits = $this->credits->execute($user);

        return [
            'version' => $user->capabilities_version,
            'tier1_active' => $user->hasTier1(),
            'tier2_active' => $user->hasTier2(),
            'is_subscriber' => $user->isSubscriber(),
            'free_until' => $user->freeAccessUntil()?->toIso8601String(),
            'features' => $this->features($user),
            'config' => $this->config($user, $platform),
            'texts' => $this->texts($user, $locale),
            'credits' => ['balance' => $credits['balance'], 'next_expiry' => $credits['next_expiry']],
        ];
    }

    /** @return array<string, array{until: string|null, source: string}> */
    private function features(User $user): array
    {
        $rows = Entitlement::query()->heldBy($user)->current()->get(['feature', 'source', 'ends_at']);
        $features = [];
        $free = EntitlementResolver::freeKeys();
        foreach ($this->rights->featuresFor($user) as $feature) {
            $row = $rows->first(static fn (Entitlement $entitlement): bool => in_array($feature, EntitlementResolver::expand($entitlement->feature), true));
            $features[$feature] = [
                'until' => $row?->ends_at?->toIso8601String(),
                'source' => $row === null ? (in_array($feature, $free, true) ? 'free' : 'giveaway') : ($row->feature === $feature ? $row->source->value : 'bundle'),
            ];
        }

        return $features;
    }

    /** @return array<string, mixed> */
    private function config(User $user, string $platform): array
    {
        $edition = config()->string('intelligence.edition');
        $assistant = config()->string('intelligence.assistant');
        $estimator = config()->string('intelligence.estimator');
        // What this server can open; the pro's own home picks from it, in the pro's order.
        $available = HomeTiles::available($estimator !== 'off', $this->maps->enabled());
        $box = PluginInstall::query()->where('user_id', $user->id)->where('status', PluginInstallStatus::Active)
            ->whereHas('plugin', static fn (Builder $q): Builder => $q->where('slug', 'like', 'biab-%'))->with('plugin:id,slug')->latest('installed_at')->first();
        $company = $user->company;

        return [
            'edition' => $edition,
            'assistant.mode' => $assistant === 'off' ? 'none' : $assistant,
            'estimator.mode' => $estimator,
            'dashboard.tiles' => HomeTiles::of($user, $available),
            // What the pro may put back on the home when arranging it.
            'dashboard.tiles_available' => $available,
            'estimator.default_hourly_rate' => $company?->hourly_rate !== null ? (float) $company->hourly_rate : null,
            'business_in_a_box' => $box === null ? null : ['slug' => $box->plugin?->slug, 'applied_at' => $box->installed_at->toDateString()],
            'reviews.google' => $this->googleReviews($company),
            'store.web_checkout' => [
                'enabled' => $edition !== 'community' && ($platform === 'ios' || config()->boolean('store.web_checkout_android')),
                'url' => '/portal/contractor/store',
            ],
        ];
    }

    /** @return array{connected: bool, badge: bool} */
    private function googleReviews(?Company $company): array
    {
        if (! $company instanceof Company) {
            return ['connected' => false, 'badge' => false];
        }

        return [
            'connected' => GoogleBusinessConnection::query()->where('company_id', $company->id)->whereNull('revoked_at')->exists(),
            'badge' => GoogleRatingSnapshot::query()->whereIn('connection_id', GoogleBusinessConnection::query()->select('id')->where('company_id', $company->id))->exists(),
        ];
    }

    /** @return array<string, string> the names and taglines of the store in the pro's language */
    private function texts(User $user, string $locale): array
    {
        $texts = [];
        foreach (resolve(PluginCatalog::class)->execute($user, $locale) as $card) {
            $texts['plugin.'.$card['slug'].'.name'] = $card['name'];
            $texts['plugin.'.$card['slug'].'.tagline'] = $card['tagline'];
        }

        return $texts;
    }
}
