<?php

declare(strict_types=1);

namespace App\Support;

final class Phone
{
    public static function toE164(string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        if (strlen($digits) === 10) {
            return '+1'.$digits;
        }

        if (strlen($digits) === 11 && str_starts_with($digits, '1')) {
            return '+'.$digits;
        }

        return null;
    }

    /**
     * How an account keeps its number: +16015550143 for a US number, however it
     * was typed (the app's repeated +1 included), so texts and lookups find it;
     * anything else as it was typed.
     */
    public static function stored(?string $raw): ?string
    {
        $raw = trim((string) self::withoutRepeatedCountryCode($raw));

        return $raw === '' ? null : (self::toE164($raw) ?? $raw);
    }

    /** The number as a tel: link dials it, digits and a leading plus; null when there is none. */
    public static function dial(?string $raw): ?string
    {
        $digits = preg_replace('/[^\d+]/', '', $raw ?? '') ?? '';

        return $digits !== '' ? $digits : null;
    }

    /** "(601) 555-0143" for a US number; anything else as it was typed. */
    public static function readable(?string $raw): ?string
    {
        if (blank($raw)) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $raw) ?? '';
        if (strlen($digits) === 11 && str_starts_with($digits, '1')) {
            $digits = substr($digits, 1);
        }

        return strlen($digits) === 10
            ? sprintf('(%s) %s-%s', substr($digits, 0, 3), substr($digits, 3, 3), substr($digits, 6))
            : $raw;
    }

    /**
     * Undoes the country code the app kept adding. Its profile screen loaded "+16625550174" into a field that already
     * shows +1, and saved "+1" plus every digit in it: "+116625550174", and one more 1 on every later save. More in
     * docs/internal/audit/Phone.md.
     */
    public static function withoutRepeatedCountryCode(?string $raw): ?string
    {
        if ($raw === null || ! str_starts_with(trim($raw), '+1')) {
            return $raw;
        }

        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if (strlen($digits) <= 11 || ! str_starts_with($digits, '11')) {
            return $raw;
        }

        while (strlen($digits) > 11 && str_starts_with($digits, '11')) {
            $digits = substr($digits, 1);
        }

        return strlen($digits) === 11 ? '+'.$digits : $raw;
    }
}
