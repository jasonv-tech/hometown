<?php

declare(strict_types=1);

namespace App\Support;

/** Values read out of a Stripe object, which arrives as an untyped array. */
final class StripeValue
{
    public static function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    /** The text, or null when Stripe sent none. */
    public static function textOrNull(mixed $value): ?string
    {
        $text = self::text($value);

        return $text === '' ? null : $text;
    }

    /** A whole number Stripe sent, or 0 for anything else. */
    public static function int(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }

    /** @return array<string, mixed> a nested object, or an empty one */
    public static function object(mixed $value): array
    {
        return is_array($value) ? array_filter($value, is_string(...), ARRAY_FILTER_USE_KEY) : [];
    }
}
