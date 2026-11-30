<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Stringable;

/** A value from JSON, a config file or a loose array, read as the type the code needs, as a cast would read it. */
final class Typed
{
    public static function int(mixed $value, int $default = 0): int
    {
        return match (true) {
            is_int($value) => $value,
            is_numeric($value) => (int) $value,
            is_bool($value) => (int) $value,
            default => $default,
        };
    }

    public static function float(mixed $value, float $default = 0.0): float
    {
        return match (true) {
            is_float($value) => $value,
            is_numeric($value) => (float) $value,
            is_bool($value) => (float) $value,
            default => $default,
        };
    }

    public static function string(mixed $value, string $default = ''): string
    {
        return match (true) {
            is_string($value) => $value,
            is_int($value), is_float($value) => (string) $value,
            is_bool($value) => $value ? '1' : '',
            $value instanceof Stringable => (string) $value,
            default => $default,
        };
    }

    /** Text that may be absent: null stays null, anything else reads as {@see self::string()}. */
    public static function stringOrNull(mixed $value): ?string
    {
        return $value === null ? null : self::string($value);
    }

    /** A number that may be absent: null or an empty field stays null. */
    public static function intOrNull(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : self::int($value);
    }

    /** A word someone wrote, or null when there is none: an empty string is no answer. */
    public static function filled(mixed $value): ?string
    {
        $text = self::string($value);

        return $text !== '' ? $text : null;
    }

    /** A flag kept as text or a number, such as a meta set to '1': on only when it says so. */
    public static function flag(mixed $value): bool
    {
        return in_array($value, [true, 1, '1', 'true', 'yes', 'on'], true);
    }

    /** A record's id, or null when there is none: 0 and below never name a row. */
    public static function id(mixed $value): ?int
    {
        $id = self::int($value);

        return $id > 0 ? $id : null;
    }

    /**
     * A map read from input or JSON, keeping only its named keys: a list or a scalar is no map.
     *
     * @return array<string, mixed>
     */
    public static function keyed(mixed $value): array
    {
        return is_array($value) ? array_filter($value, is_string(...), ARRAY_FILTER_USE_KEY) : [];
    }

    /**
     * The values of a list read from input or JSON, in order: anything else is an empty list.
     *
     * @return list<mixed>
     */
    public static function list(mixed $value): array
    {
        return is_array($value) ? array_values($value) : [];
    }

    /** The one file a form sent under a field; none when it sent nothing or a list of them. */
    public static function upload(mixed $value): ?UploadedFile
    {
        return $value instanceof UploadedFile ? $value : null;
    }

    /** An answer actually given, by a form or the model: anything but null, '', '0', 0, 0.0, false or []. */
    public static function given(mixed $value): bool
    {
        return ! in_array($value, [null, '', '0', 0, 0.0, false, []], true);
    }
}
