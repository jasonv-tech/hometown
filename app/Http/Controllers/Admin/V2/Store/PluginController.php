<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2\Store;

use App\Domain\Store\PluginManifestValidator;
use App\Enums\Store\PluginInstallStatus;
use App\Enums\Store\PluginStatus;
use App\Http\Controllers\Controller;
use App\Models\Store\Plugin;
use App\Models\Store\PluginInstall;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** The store's plugins from the team's side: their state, price and store ids, and how many pros turned each on. */
final class PluginController extends Controller
{
    public function index(): Response
    {
        $installs = PluginInstall::query()->where('status', PluginInstallStatus::Active)->selectRaw('plugin_id, COUNT(*) AS n')->groupBy('plugin_id')->toBase()->pluck('n', 'plugin_id');

        return Inertia::render('store/index', [
            'plugins' => Plugin::query()->with('translations')->orderBy('sort_order')->get()->map(static fn (Plugin $plugin): array => [
                'id' => $plugin->id, 'slug' => $plugin->slug, 'name' => $plugin->translation('en')->name ?? $plugin->slug,
                'category' => $plugin->category, 'kind' => $plugin->activation_kind->value, 'status' => $plugin->status->value,
                'pricing_model' => $plugin->pricing_model->value, 'monthly_price_cents' => $plugin->monthly_price_cents,
                'one_time_price_cents' => $plugin->one_time_price_cents, 'ai_monthly_price_cents' => $plugin->ai_monthly_price_cents,
                'included_credits' => $plugin->included_credits, 'stripe_price_id' => $plugin->stripe_price_id,
                'stripe_one_time_price_id' => $plugin->stripe_one_time_price_id, 'stripe_ai_price_id' => $plugin->stripe_ai_price_id,
                'apple_sku' => $plugin->apple_sku, 'google_sku' => $plugin->google_sku, 'installs' => Typed::int($installs[$plugin->id] ?? 0),
                'locales' => $plugin->translations->pluck('locale')->values()->all(),
            ])->values()->all(),
        ]);
    }

    public function update(Request $request, Plugin $plugin): RedirectResponse
    {
        $data = ValidInput::of($request->all(), [
            'status' => ['required', Rule::enum(PluginStatus::class)],
            'monthly_price_cents' => ['required', 'integer', 'min:0', 'max:100000'],
            'one_time_price_cents' => ['sometimes', 'integer', 'min:0', 'max:100000'],
            'ai_monthly_price_cents' => ['sometimes', 'integer', 'min:0', 'max:100000'],
            'included_credits' => ['required', 'integer', 'min:0', 'max:100000'],
            'stripe_price_id' => ['nullable', 'string', 'max:64', 'starts_with:price_'],
            'stripe_one_time_price_id' => ['nullable', 'string', 'max:64', 'starts_with:price_'],
            'stripe_ai_price_id' => ['nullable', 'string', 'max:64', 'starts_with:price_'],
            'apple_sku' => ['nullable', 'string', 'max:120'],
            'google_sku' => ['nullable', 'string', 'max:120'],
        ]);
        $publishing = ($data['status'] ?? null) === PluginStatus::Published->value && $plugin->status !== PluginStatus::Published;
        if ($publishing && ($plugin->translations()->whereIn('locale', ['en', 'es'])->count() < 2 || PluginManifestValidator::errors($plugin->manifest) !== [])) {
            return back()->withErrors(['status' => 'A plugin is published with an English and a Spanish card and a valid manifest.']);
        }

        $plugin->forceFill([...$data, 'published_at' => $publishing ? now() : $plugin->published_at])->save();

        return back()->with('success', "{$plugin->slug} saved.");
    }
}
