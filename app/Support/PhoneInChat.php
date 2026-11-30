<?php

declare(strict_types=1);

namespace App\Support;

/**
 * A phone number in what a customer wrote. Strict on purpose: a ZIP, a street number or a card read as a phone books a job
 * against a number that rings nowhere, so only a well-formed North American number counts.
 */
final class PhoneInChat
{
    /** Area code and exchange start 2-9; digit boundaries stop it carving ten digits out of a longer run. */
    private const string NANP = '/(?<![\d\-])(?:\+?1[\s.\-]?)?\(?([2-9]\d{2})\)?[\s.\-]?([2-9]\d{2})[\s.\-]?(\d{4})(?!\d)/';

    /** The ten digits, or null when the text holds no phone number. */
    public static function in(string $text): ?string
    {
        if ((preg_match(self::NANP, $text, $m) !== 1)) {
            return null;
        }

        return $m[1].$m[2].$m[3];
    }
}
