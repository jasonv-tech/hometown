<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\App;

use App\Actions\Store\ActivatePluginAction;
use App\Actions\Store\DeactivatePluginAction;
use App\Actions\Store\PluginCatalog;
use App\Domain\Store\SettingsValidator;
use App\Enums\Store\PluginStatus;
use App\Exceptions\Store\PluginActivationRefused;
use App\Http\Controllers\Controller;
use App\Models\Store\Plugin;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use LogicException;

/** The add-ons of the app: the catalog in the pro's language, and turning one on or off. */
final class PluginController extends Controller
{
    public function index(Request $request, PluginCatalog $catalog): JsonResponse
    {
        $cards = $catalog->execute($this->pro($request), str_starts_with($request->string('locale', 'en')->toString(), 'es') ? 'es' : 'en');
        // An add-on an older app cannot show right (a plan's feature would read as free) waits for the app it needs.
        $app = trim((string) $request->header('X-App-Version', ''));
        $shown = $app === '' ? $cards : array_values(array_filter($cards, static fn (array $card): bool => $card['min_app_version'] === null || version_compare($app, $card['min_app_version'], '>=')));

        return response()->json(['data' => $shown]);
    }

    public function activate(Request $request, string $slug, ActivatePluginAction $activate): JsonResponse
    {
        $user = $this->pro($request);
        $key = trim((string) $request->header('Idempotency-Key', ''));
        if ($key === '') {
            return response()->json(['message' => 'Send an Idempotency-Key header.', 'error' => 'idempotency_key_required'], 400);
        }

        $plugin = $this->published($slug);
        $settings = $request->input('settings');
        if ($settings !== null && (! is_array($settings) || SettingsValidator::errors($plugin->settings_schema ?? [], $settings) !== [])) {
            return response()->json(['message' => 'These settings do not fit this add-on.', 'error' => 'settings_invalid'], 422);
        }

        $seen = Cache::get('plugin-activate:'.$user->id.':'.$key);
        if (is_string($seen) && $seen !== $slug) {
            return response()->json(['message' => 'This Idempotency-Key was used for another add-on.', 'error' => 'idempotency_conflict'], 409);
        }

        try {
            $installs = $activate->execute($user, $plugin, is_array($settings) ? Typed::keyed($settings) : null);
        } catch (PluginActivationRefused $pluginActivationRefused) {
            return response()->json(['message' => $pluginActivationRefused->getMessage(), 'error' => 'entitlement_required', 'checkout' => $pluginActivationRefused->checkout], 402);
        }

        Cache::put('plugin-activate:'.$user->id.':'.$key, $slug, now()->addDay());
        $install = $installs[0] ?? throw new LogicException('Activating an add-on installs it.');

        return response()->json(['data' => ['plugin' => $plugin->slug, 'status' => $install->status->value, 'settings' => $install->settings, 'installed_at' => $install->installed_at->toIso8601String()]]);
    }

    public function deactivate(Request $request, string $slug, DeactivatePluginAction $deactivate): JsonResponse
    {
        $deactivate->execute($this->pro($request), $this->published($slug));

        return response()->json(['data' => ['plugin' => $slug, 'status' => 'removed']]);
    }

    private function pro(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }

    private function published(string $slug): Plugin
    {
        return Plugin::query()->where('slug', $slug)->where('status', PluginStatus::Published)->firstOr(static fn () => abort(response()->json(['message' => 'No such add-on.', 'error' => 'not_found'], 404)));
    }
}
