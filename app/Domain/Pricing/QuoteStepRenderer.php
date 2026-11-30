<?php

declare(strict_types=1);

namespace App\Domain\Pricing;

use App\Support\Typed;
use Illuminate\Support\Facades\Lang;
use NumberFormatter;

/**
 * A quote's breakdown in the tenant's language: each step's key is looked up in the locale, then its
 * language (es-MX, es), then English. Numbers are formatted for the locale; trades, actions and units
 * are named in it when it has the word.
 */
final class QuoteStepRenderer
{
    /** The params that are words, and the dictionary in lang/<locale>/pricing.php that names them. */
    private const array WORDS = ['trade' => 'trades', 'action' => 'actions'];

    /**
     * The step keys as an estimate stored them in JSON: each line kept when it has a key and its params.
     *
     * @return list<array{key: string, params: array<string, string|array{0: float, 1: int}>}>
     */
    public static function stored(mixed $stored): array
    {
        $keys = [];
        foreach (Typed::list($stored) as $line) {
            $key = Typed::filled(data_get($line, 'key'));
            $params = data_get($line, 'params');
            if ($key !== null && is_array($params)) {
                $keys[] = ['key' => $key, 'params' => self::storedParams($params)];
            }
        }

        return $keys;
    }

    /**
     * @param  list<array{key: string, params: array<string, string|array{0: float, 1: int}>}>  $stepKeys
     * @param  list<string>  $english  the engine's own text, used for a line no language has
     * @return array{steps: list<string>, fallback: string|null} fallback is "en" when any line had to be English
     */
    public function render(array $stepKeys, array $english, string $locale): array
    {
        $chain = $this->chain($locale);
        $steps = [];
        $fallback = null;
        foreach ($stepKeys as $index => $step) {
            [$steps[], $fellBack] = $this->line($step, $english[$index] ?? $step['key'], $chain, $locale);
            if ($fellBack) {
                $fallback = 'en';
            }
        }

        return ['steps' => $steps, 'fallback' => $fallback];
    }

    /**
     * One step in the first language of the chain that has it; true when that was not the locale's.
     *
     * @param  array{key: string, params: array<string, string|array{0: float, 1: int}>}  $step
     * @param  non-empty-list<string>  $chain
     * @return array{0: string, 1: bool}
     */
    private function line(array $step, string $english, array $chain, string $locale): array
    {
        $found = $this->firstLocaleWith('pricing.steps.'.$step['key'], $chain);
        $fellBack = $chain[0] !== 'en' && ($found === null || $found === 'en');
        if ($found === null) {
            return [$english, $fellBack];
        }

        $line = Lang::get('pricing.steps.'.$step['key'], $this->replacements($step['params'], $chain, $locale), $found);

        return [is_string($line) ? $line : $step['key'], $fellBack];
    }

    /** @return non-empty-list<string> */
    private function chain(string $locale): array
    {
        $language = explode('-', $locale)[0];

        return array_values(array_unique([$locale, $language, 'en']));
    }

    /** @param list<string> $chain */
    private function firstLocaleWith(string $key, array $chain): ?string
    {
        foreach ($chain as $candidate) {
            if (Lang::has($key, $candidate, false)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @param  array<string, string|array{0: float, 1: int}>  $params
     * @param  list<string>  $chain
     * @return array<string, string>
     */
    private function replacements(array $params, array $chain, string $locale): array
    {
        $out = [];
        foreach ($params as $name => $value) {
            $out[$name] = match (true) {
                is_array($value) => $this->number($value[0], $value[1], $locale),
                isset(self::WORDS[$name]) => $this->word(self::WORDS[$name], $value, $chain),
                default => $value,
            };
        }

        $count = is_array($params['qty'] ?? null) ? $params['qty'][0] : 1.0;
        if (is_string($params['unit'] ?? null)) {
            $out['unit'] = $this->unit($params['unit'], $count, $chain);
            $out['unit_one'] = $this->unit($params['unit'], 1.0, $chain);
        }

        if (is_array($params['hours'] ?? null)) {
            $language = $this->firstLocaleWith('pricing.hours', $chain) ?? 'en';
            $out['hours_label'] = trans_choice('pricing.hours', $params['hours'][0] === 1.0 ? 1 : 2, ['count' => $out['hours'] ?? ''], $language);
        }

        return $out;
    }

    /** Decimals as given; a negative count trims trailing zeros up to that many places. */
    private function number(float $value, int $decimals, string $locale): string
    {
        $format = new NumberFormatter(str_replace('-', '_', $locale), NumberFormatter::DECIMAL);
        $format->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, abs($decimals));
        $format->setAttribute(NumberFormatter::MIN_FRACTION_DIGITS, max(0, $decimals));

        return (string) $format->format($value);
    }

    /**
     * A trade or an action in the first language of the chain that names it.
     *
     * @param  list<string>  $chain
     */
    private function word(string $group, string $value, array $chain): string
    {
        $found = $this->firstLocaleWith("pricing.{$group}.{$value}", $chain);
        $word = $found === null ? null : Lang::get("pricing.{$group}.{$value}", [], $found);

        return is_string($word) ? $word : str_replace('_', ' ', $value);
    }

    /** @param list<string> $chain */
    private function unit(string $unit, float $count, array $chain): string
    {
        $found = $this->firstLocaleWith("pricing.units.{$unit}", $chain);

        return $found === null ? str_replace('_', ' ', $unit) : trans_choice("pricing.units.{$unit}", $count, [], $found);
    }

    /**
     * @param  array<mixed>  $params
     * @return array<string, string|array{0: float, 1: int}>
     */
    private static function storedParams(array $params): array
    {
        $read = [];
        foreach ($params as $name => $value) {
            $read[(string) $name] = is_array($value) ? [Typed::float($value[0] ?? 0), Typed::int($value[1] ?? 0)] : Typed::string($value);
        }

        return $read;
    }
}
