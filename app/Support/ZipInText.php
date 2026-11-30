<?php

declare(strict_types=1);

namespace App\Support;

/**
 * A US ZIP the customer typed.
 */
final class ZipInText
{
    /** The ZIP in a message, never an amount or a measurement; the last one, as in an address. */
    public static function in(string $text): ?string
    {
        if ((preg_match_all('/(?<![\d$,.\-])(\d{5})(?!\d)(?![.,\-]\d)(?!\s*(?:sq\b|square|ft\b|feet|foot|lbs?\b|pounds|dollars|btu|gal\b|gallons|miles|mi\b|k\b))/iu', $text, $m) < 1)) {
            return null;
        }

        return Typed::filled(end($m[1]));
    }
}
