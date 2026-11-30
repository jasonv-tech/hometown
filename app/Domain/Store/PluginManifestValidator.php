<?php

declare(strict_types=1);

namespace App\Domain\Store;

use Closure;

/**
 * The checks of resources/schemas/plugin-manifest.json, in code: no key the schema does not list, every required
 * key, and each value of its kind. A manifest with affiliate or integration settings is refused until phase two.
 */
final class PluginManifestValidator
{
    private const array REQUIRED = ['handle', 'version', 'platform', 'activation_kind', 'feature_keys', 'pricing', 'publisher'];

    private const array OPTIONAL = ['category', 'settings_schema', 'default_config', 'scopes', 'optional_scopes', 'min_app_version', 'install_url', 'oauth', 'webhooks'];

    private const array CATEGORIES = ['Estimates & Pricing', 'AI & Automation', 'Reviews & Reputation', 'Materials & Equipment'];

    private const array KINDS = ['feature', 'config', 'bundle', 'integration'];

    private const string SEMVER = '/^\d+\.\d+\.\d+$/';

    /**
     * @param  array<array-key, mixed>  $manifest
     * @return list<string> what is wrong, empty for a valid manifest
     */
    public static function errors(array $manifest): array
    {
        $errors = [];
        foreach (array_diff(array_map(strval(...), array_keys($manifest)), [...self::REQUIRED, ...self::OPTIONAL]) as $unknown) {
            $errors[] = "{$unknown} is not a manifest key.";
        }

        foreach (array_diff(self::REQUIRED, array_keys($manifest)) as $missing) {
            $errors[] = "{$missing} is required.";
        }

        return [...$errors, ...self::values($manifest), ...self::pricing($manifest['pricing'] ?? null)];
    }

    /**
     * @param  array<array-key, mixed>  $manifest
     * @return list<string>
     */
    private static function values(array $manifest): array
    {
        $errors = [];
        foreach ([...self::identityChecks($manifest), ...self::optionalChecks($manifest)] as $key => $valid) {
            // A missing key is reported once, as missing.
            if (! $valid && array_key_exists($key, $manifest)) {
                $errors[] = "{$key} is not valid.";
            }
        }

        return $errors;
    }

    /**
     * What the plugin is: its handle, version, platform, category, kind, features and publisher.
     *
     * @param  array<mixed>  $manifest
     * @return array<string, bool> each required field and whether it passed
     */
    private static function identityChecks(array $manifest): array
    {
        $handle = $manifest['handle'] ?? null;
        $publisher = $manifest['publisher'] ?? null;

        return [
            'handle' => is_string($handle) && preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $handle) === 1 && strlen($handle) <= 80,
            'version' => self::semver($manifest['version'] ?? null),
            'platform' => ($manifest['platform'] ?? null) === 'pro_app',
            'category' => ($manifest['category'] ?? null) === null || in_array($manifest['category'], self::CATEGORIES, true),
            'activation_kind' => in_array($manifest['activation_kind'] ?? null, self::KINDS, true),
            'feature_keys' => self::keys($manifest['feature_keys'] ?? null, '/^[a-z0-9_-]+(\.[a-z0-9_-]+)+$/'),
            'publisher' => is_string($publisher) && trim($publisher) !== '' && strlen($publisher) <= 120,
        ];
    }

    /**
     * What the plugin may also declare, each valid when absent.
     *
     * @param  array<mixed>  $manifest
     * @return array<string, bool> each optional field and whether it passed
     */
    private static function optionalChecks(array $manifest): array
    {
        $absentOr = static fn (string $key, Closure $valid): bool => ! isset($manifest[$key]) || $valid($manifest[$key]);

        return [
            'scopes' => ! array_key_exists('scopes', $manifest) || self::keys($manifest['scopes'], '/^\S+$/'),
            'optional_scopes' => ! array_key_exists('optional_scopes', $manifest) || self::keys($manifest['optional_scopes'], '/^\S+$/'),
            'settings_schema' => $absentOr('settings_schema', is_array(...)),
            'default_config' => $absentOr('default_config', is_array(...)),
            'install_url' => $absentOr('install_url', self::https(...)),
            'oauth' => $absentOr('oauth', self::oauth(...)),
            'webhooks' => $absentOr('webhooks', self::webhooks(...)),
            'min_app_version' => $absentOr('min_app_version', self::semver(...)),
        ];
    }

    private static function semver(mixed $version): bool
    {
        return is_string($version) && preg_match(self::SEMVER, $version) === 1;
    }

    /** @return list<string> */
    private static function pricing(mixed $pricing): array
    {
        if ($pricing === null) {
            return [];
        }

        if (! is_array($pricing) || array_diff(array_keys($pricing), ['model', 'monthly_price_cents', 'one_time_price_cents', 'ai_monthly_price_cents', 'ai_feature_keys', 'currency', 'included_credits']) !== []) {
            return ['pricing is not valid.'];
        }

        return self::validPricing($pricing) ? [] : ['pricing is not valid.'];
    }

    /** @param  array<mixed>  $pricing */
    private static function validPricing(array $pricing): bool
    {
        $count = static fn (string $key): bool => ! isset($pricing[$key]) || (is_int($pricing[$key]) && $pricing[$key] >= 0);
        $currency = $pricing['currency'] ?? null;
        // The features a one-time plugin's AI subscription opens: feature keys, and only on a one-time plugin.
        $ai = $pricing['ai_feature_keys'] ?? null;
        $aiKeys = $ai === null || (($pricing['model'] ?? null) === 'one_time' && is_array($ai) && array_is_list($ai) && array_filter($ai, static fn (mixed $key): bool => ! is_string($key) || preg_match('/^[a-z0-9_.]+$/', $key) !== 1) === []);

        return in_array($pricing['model'] ?? null, ['free', 'monthly', 'one_time'], true)
            && $count('monthly_price_cents') && $count('one_time_price_cents') && $count('ai_monthly_price_cents') && $count('included_credits') && $aiKeys
            && ($currency === null || (is_string($currency) && preg_match('/^[A-Z]{3}$/', $currency) === 1));
    }

    private static function https(mixed $url): bool
    {
        return is_string($url) && str_starts_with($url, 'https://') && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    /** Exact https redirect URIs; only localhost may use http, on any port. */
    private static function oauth(mixed $oauth): bool
    {
        $uris = is_array($oauth) && array_keys($oauth) === ['redirect_uris'] ? $oauth['redirect_uris'] ?? null : null;
        if (! is_array($uris) || $uris === []) {
            return false;
        }

        foreach ($uris as $uri) {
            $local = is_string($uri) && preg_match('#^http://(localhost|127\.0\.0\.1)(:\d+)?/#', $uri) === 1;
            if (! $local && ! self::https($uri)) {
                return false;
            }
        }

        return true;
    }

    private static function webhooks(mixed $webhooks): bool
    {
        return is_array($webhooks) && array_diff(array_keys($webhooks), ['url', 'events']) === [] && self::https($webhooks['url'] ?? null)
            && self::keys($webhooks['events'] ?? null, '/^[a-z_]+\.[a-z_.]+$/');
    }

    private static function keys(mixed $keys, string $pattern): bool
    {
        if (! is_array($keys) || ! array_is_list($keys) || count($keys) !== count(array_unique($keys, SORT_REGULAR))) {
            return false;
        }

        return array_all($keys, fn (mixed $key): bool => is_string($key) && preg_match($pattern, $key) === 1);
    }
}
