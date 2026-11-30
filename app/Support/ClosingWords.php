<?php

declare(strict_types=1);

namespace App\Support;

/**
 * A text that only closes a turn ("Ok", "It's no problem", "Thanks!", "👍"): nothing in it waits for an answer, so a
 * conversation the pro took over stays with the pro. A question, a "no" or any other word is something to answer.
 */
final class ClosingWords
{
    /** Said together they close a turn; "no" alone may refuse, so it only counts inside these. */
    private const array PHRASES = [
        'no problem', 'no problemo', 'no prob', 'no worries', 'its no problem', 'it is no problem', 'thats fine',
        'that works', 'sounds good', 'see you', 'see ya', 'got it', 'will do', 'have a good day', 'have a nice day',
        'de nada', 'no hay problema', 'no te preocupes', 'nos vemos', 'muchas gracias', 'esta bien', 'está bien',
    ];

    private const array WORDS = [
        'ok', 'okay', 'okey', 'okie', 'k', 'kk', 'thanks', 'thank', 'you', 'u', 'ty', 'thx', 'tysm', 'great', 'perfect',
        'cool', 'awesome', 'good', 'fine', 'sure', 'alright', 'yes', 'yep', 'yeah', 'ya', 'then', 'so', 'much', 'very',
        'appreciate', 'it', 'its', 'thats', 'sir', 'maam', 'lol', 'haha', 'gracias', 'vale', 'perfecto', 'listo', 'bueno', 'sale',
        'claro', 'si', 'sí', 'excelente', 'entendido', 'gracia', 'mil', 'ah', 'oh', 'and', 'all', 'right',
    ];

    public static function only(?string $text): bool
    {
        $text = mb_strtolower(trim((string) $text));
        if ($text === '' || mb_strlen($text) > 60 || str_contains($text, '?') || str_contains($text, '¿')) {
            return false;
        }

        $words = trim((string) preg_replace('/\s+/u', ' ', (string) preg_replace("/[^\p{L}\s]+/u", '', str_replace(['’', "'"], '', $text))));
        foreach (self::PHRASES as $phrase) {
            $words = trim(str_replace(str_replace("'", '', $phrase), ' ', ' '.$words.' '));
        }

        return array_diff(preg_split('/\s+/u', $words, -1, PREG_SPLIT_NO_EMPTY) ?: [], self::WORDS) === [];
    }
}
