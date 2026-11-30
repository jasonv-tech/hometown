<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Http\Controllers\Controller;
use App\Models\Store\Plugin;
use App\Models\Store\PluginTranslation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Imports the store's cards from JSON: {"<slug>": {"<locale>": {"name", "tagline", "description"}}}. Every card
 * is checked before any is written, so a bad file changes nothing.
 */
final class TranslationController extends Controller
{
    public function import(Request $request): RedirectResponse
    {
        Validator::validate($request->all(), ['cards' => ['required', 'json', 'max:200000']]);
        $cards = json_decode($request->string('cards')->toString(), true);
        $rows = $this->rowsFrom(is_array($cards) ? $cards : []);
        if (is_string($rows)) {
            return back()->withErrors(['cards' => $rows]);
        }

        foreach ($rows as [$pluginId, $locale, $values]) {
            PluginTranslation::query()->updateOrCreate(['plugin_id' => $pluginId, 'locale' => $locale], $values);
        }

        return back()->with('success', count($rows).' cards imported.');
    }

    /**
     * Each card of a known plugin as a row to save, or what is wrong with the first card that is not valid.
     *
     * @param  array<mixed>  $cards
     * @return list<array{0: int, 1: string, 2: array<string, string>}>|string
     */
    private function rowsFrom(array $cards): array|string
    {
        $rows = [];
        foreach ($cards as $slug => $locales) {
            $plugin = Plugin::query()->where('slug', (string) $slug)->first();
            $more = $plugin instanceof Plugin && is_array($locales) ? $this->rowsOfPlugin($plugin, $locales, (string) $slug) : [];
            if (is_string($more)) {
                return $more;
            }

            $rows = [...$rows, ...$more];
        }

        return $rows;
    }

    /**
     * @param  array<mixed>  $locales
     * @return list<array{0: int, 1: string, 2: array<string, string>}>|string
     */
    private function rowsOfPlugin(Plugin $plugin, array $locales, string $slug): array|string
    {
        $rows = [];
        foreach ($locales as $locale => $card) {
            $values = $this->cardOf($locale, $card);
            if ($values === null) {
                return "The {$locale} card of {$slug} is not valid.";
            }

            $rows[] = [$plugin->id, (string) $locale, $values];
        }

        return $rows;
    }

    /** @return array{name: string, tagline: string, description_md: string}|null */
    private function cardOf(int|string $locale, mixed $card): ?array
    {
        $name = data_get($card, 'name');
        $tagline = data_get($card, 'tagline');
        $description = data_get($card, 'description');
        if (! in_array($locale, ['en', 'es'], true) || ! is_string($name) || ! is_string($tagline) || ! is_string($description)) {
            return null;
        }

        return mb_strlen($name) > 120 || mb_strlen($tagline) > 160 ? null : ['name' => $name, 'tagline' => $tagline, 'description_md' => $description];
    }
}
