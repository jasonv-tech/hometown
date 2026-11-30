<?php

declare(strict_types=1);

namespace App\Domain\Store;

use App\Support\Typed;

/**
 * A plugin's settings against its settings_schema: an object schema with properties of type string, integer,
 * number, boolean or array, an optional enum, and no key the schema does not list.
 */
final class SettingsValidator
{
    private const array TYPES = ['string' => 'is_string', 'integer' => 'is_int', 'number' => 'is_numeric', 'boolean' => 'is_bool', 'array' => 'is_array'];

    /**
     * @param  array<array-key, mixed>  $schema
     * @param  array<array-key, mixed>  $settings
     * @return list<string> the settings that do not fit
     */
    public static function errors(array $schema, array $settings): array
    {
        $properties = is_array($schema['properties'] ?? null) ? $schema['properties'] : [];
        $unfit = array_keys(array_filter($settings, static fn (mixed $value, int|string $name): bool => ! is_array($properties[$name] ?? null) || ! self::fits($properties[$name], $value), ARRAY_FILTER_USE_BOTH));
        $missing = array_filter(is_array($schema['required'] ?? null) ? $schema['required'] : [], static fn (mixed $required): bool => is_string($required) && ! array_key_exists($required, $settings));

        return [...array_map(strval(...), $unfit), ...array_values($missing)];
    }

    /** @param array<array-key, mixed> $rule */
    private static function fits(array $rule, mixed $value): bool
    {
        $check = self::TYPES[Typed::string($rule['type'] ?? '')] ?? null;
        if ($check === null || ! $check($value)) {
            return false;
        }

        return ! is_array($rule['enum'] ?? null) || in_array($value, $rule['enum'], true);
    }
}
