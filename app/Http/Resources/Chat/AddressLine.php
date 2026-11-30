<?php

declare(strict_types=1);

namespace App\Http\Resources\Chat;

use App\Models\Address;

/** An address on one line for the chat's map; what the first line already says is not said again. */
final class AddressLine
{
    public static function of(mixed $address): ?string
    {
        if (! $address instanceof Address) {
            return null;
        }

        $first = self::text($address->line1);
        $parts = [$first];
        foreach ([$address->city, $address->state, $address->zipcode] as $part) {
            $parts[] = self::saidIn($first, $part) ? '' : self::text($part);
        }

        return implode(', ', array_filter($parts, static fn (string $part): bool => $part !== '' && $part !== '0'));
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    private static function saidIn(string $first, mixed $part): bool
    {
        $part = trim(self::text($part));

        return $part !== '' && preg_match('/\b'.preg_quote($part, '/').'\b/i', $first) === 1;
    }
}
