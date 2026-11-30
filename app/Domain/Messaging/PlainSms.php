<?php

declare(strict_types=1);

namespace App\Domain\Messaging;

/** A chat reply as a plain text message: no markdown, no list markers, and straight quotes, which cost fewer segments. */
final class PlainSms
{
    private const array MARKUP = [
        '/\*\*(.+?)\*\*/s' => '$1',
        '/\[([^\]]+)\]/' => '$1',
        '/(?<!\w)[*_]{1,2}(.+?)[*_]{1,2}(?!\w)/s' => '$1',
        '/^\s*#{1,6}\s*/m' => '',
        '/^\s*[•\-\*]\s+/m' => '',
        '/^\s*\d+[.)]\s+/m' => '',
        '/\n{3,}/' => "\n\n",
        '/[ \t]{2,}/' => ' ',
    ];

    public static function from(string $text): string
    {
        $plain = (string) preg_replace(array_keys(self::MARKUP), array_values(self::MARKUP), $text);

        return trim(strtr($plain, ['’' => "'", '‘' => "'", '“' => '"', '”' => '"']));
    }
}
