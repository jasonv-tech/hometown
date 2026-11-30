<?php

declare(strict_types=1);

namespace App\Support;

/** The street and house number of an address line, so two spellings of the same place compare equal. */
final class OwnAddress
{
    /** Suffixes and directions written either way: "Seabreeze Avenue 418" is "418 Seabreeze Ave". */
    private const array SAME_WORD = [
        'avenue' => 'ave', 'boulevard' => 'blvd', 'circle' => 'cir', 'court' => 'ct',
        'drive' => 'dr', 'highway' => 'hwy', 'lane' => 'ln', 'parkway' => 'pkwy',
        'place' => 'pl', 'road' => 'rd', 'street' => 'st', 'terrace' => 'ter',
        'trail' => 'trl', 'north' => 'n', 'south' => 's', 'east' => 'e', 'west' => 'w',
    ];

    /** Whether two lines name the same street and house number, however each was written. */
    public static function same(string $one, ?string $other): bool
    {
        $street = self::street($other);

        return $street !== null && self::street($one) === $street;
    }

    /** The house number and the street's words, in any order; null without both. */
    public static function street(?string $line): ?string
    {
        $first = strtolower(trim(explode(',', (string) $line)[0]));
        $words = preg_split('/[^a-z0-9]+/', $first, -1, PREG_SPLIT_NO_EMPTY);
        $words = $words === false ? [] : $words;
        if (count($words) < 2 || preg_grep('/^\d+[a-z]?$/', $words) === []) {
            return null;
        }

        $words = array_map(static fn (string $w): string => self::SAME_WORD[$w] ?? $w, $words);
        sort($words);

        return implode(' ', $words);
    }
}
