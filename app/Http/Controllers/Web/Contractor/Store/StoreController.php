<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Contractor\Store;

use App\Actions\Store\ActivatePluginAction;
use App\Actions\Store\DeactivatePluginAction;
use App\Actions\Store\PluginCatalog;
use App\Actions\Store\RatePluginAction;
use App\Actions\Store\StartPluginCheckoutAction;
use App\Domain\Store\SettingsValidator;
use App\Enums\Store\PluginInstallStatus;
use App\Enums\Store\PluginStatus;
use App\Exceptions\Store\PluginActivationRefused;
use App\Http\Controllers\Controller;
use App\Http\Resources\Portal\PortalUserResource;
use App\Models\Store\Plugin;
use App\Models\Store\PluginInstall;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The store in the contractor portal: the shelves, what the pro turned on, one plugin's card, and the writes
 * behind them. A paid plugin is bought through Stripe Checkout; the right comes from its webhook.
 */
final class StoreController extends Controller
{
    public function index(Request $request, PluginCatalog $catalog): View
    {
        return $this->page('contractor-store', 'Store', ['plugins' => $catalog->execute($this->pro($request), $this->locale())]);
    }

    public function installed(Request $request, PluginCatalog $catalog): View
    {
        $plugins = array_values(array_filter($catalog->execute($this->pro($request), $this->locale()), static fn (array $card): bool => $card['installed']));

        return $this->page('contractor-store-installed', 'Installed', ['plugins' => $plugins]);
    }

    public function show(Request $request, string $slug, PluginCatalog $catalog): View
    {
        $card = collect($catalog->execute($this->pro($request), $this->locale()))->firstWhere('slug', $slug);
        abort_if($card === null, 404);
        $plugin = $this->published($slug);

        return $this->page('contractor-store-plugin', (string) $card['name'], [
            'plugin' => $card,
            'settingsSchema' => $plugin->settings_schema,
            'checkout' => $request->query('checkout'),
        ]);
    }

    public function install(Request $request, string $slug, ActivatePluginAction $activate): JsonResponse
    {
        try {
            $activate->execute($this->pro($request), $this->published($slug));
        } catch (PluginActivationRefused $pluginActivationRefused) {
            return response()->json(['message' => $pluginActivationRefused->getMessage(), 'error' => 'entitlement_required', 'checkout' => $pluginActivationRefused->checkout], 402);
        }

        return response()->json(['status' => 'active']);
    }

    public function uninstall(Request $request, string $slug, DeactivatePluginAction $deactivate): JsonResponse
    {
        $deactivate->execute($this->pro($request), $this->published($slug));

        return response()->json(['status' => 'removed']);
    }

    public function settings(Request $request, string $slug): JsonResponse
    {
        $plugin = $this->published($slug);
        $settings = $request->input('settings');
        if (! is_array($settings) || SettingsValidator::errors($plugin->settings_schema ?? [], $settings) !== []) {
            return response()->json(['message' => 'These settings do not fit this plugin.', 'error' => 'settings_invalid'], 422);
        }

        $updated = PluginInstall::query()->where('plugin_id', $plugin->id)->where('user_id', $this->pro($request)->id)->where('status', PluginInstallStatus::Active)
            ->update(['settings' => json_encode($settings), 'updated_at' => now()]);
        if ($updated === 0) {
            return response()->json(['message' => 'Turn the plugin on first.', 'error' => 'not_installed'], 409);
        }

        User::query()->whereKey($this->pro($request)->id)->increment('capabilities_version');

        return response()->json(['status' => 'saved', 'settings' => $settings]);
    }

    public function checkout(Request $request, string $slug, StartPluginCheckoutAction $checkout): JsonResponse
    {
        // what=ai buys the AI subscription of a one-time plugin the pro owns; anything else buys the plugin.
        $what = $request->input('what') === StartPluginCheckoutAction::AI ? StartPluginCheckoutAction::AI : StartPluginCheckoutAction::PLUGIN;
        $url = $checkout->execute($this->pro($request), $this->published($slug), $what);

        return $url === null
            ? response()->json(['message' => 'This plugin is not sold on the web yet.', 'error' => 'not_for_sale'], 409)
            : response()->json(['url' => $url]);
    }

    public function rate(Request $request, string $slug, RatePluginAction $rate): JsonResponse
    {
        $stars = $request->validate(['stars' => ['required', 'integer', 'between:1,5']])['stars'];
        $result = $rate->execute($this->pro($request), $this->published($slug), (int) $stars);

        return $result === null
            ? response()->json(['message' => 'Rate an add-on once you use it.', 'error' => 'not_in_use'], 409)
            : response()->json($result);
    }

    /** @param array<string, mixed> $props */
    private function page(string $page, string $title, array $props): View
    {
        $user = auth()->user();

        return view('web.portal.page', [
            'page' => $page, 'portal' => 'contractor', 'title' => $title,
            'user' => $user instanceof User ? PortalUserResource::of($user) : null, 'props' => $props,
        ]);
    }

    private function pro(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }

    /**
     * The contractor portal is in English only, so its store is too: the cards in the pro's language would sit in an
     * English page. The app, translated end to end, asks for the pro's language itself.
     */
    private function locale(): string
    {
        return 'en';
    }

    private function published(string $slug): Plugin
    {
        return Plugin::query()->where('slug', $slug)->where('status', PluginStatus::Published)->firstOrFail();
    }
}
