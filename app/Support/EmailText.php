<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * What an email must never split across two lines: a phone number, a time and a day of the month. On a phone they broke
 * as "(601) / 385-1449" and "9:00 / AM CT", right in the detail the reader needs. Only the text between tags is
 * touched, never an attribute.
 */
final class EmailText
{
    private const string TOGETHER = '/\(\d{3}\) \d{3}-\d{4}|\b\d{1,2}:\d{2} (?:AM|PM)(?: CT)?\b|\b(?:Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec) \d{1,2}\b/';

    public static function keepTogether(string $html): HtmlString
    {
        $parts = str($html)->split('/(<[^>]*>)/', -1, PREG_SPLIT_DELIM_CAPTURE)->all();
        $inText = true;
        foreach ($parts as $i => $part) {
            $isTag = str_starts_with($part, '<');
            // Text inside <style> or <title> is not read as words.
            if ($isTag) {
                $inText = (preg_match('/^<(style|script|title)\b/i', $part) !== 1);

                continue;
            }

            if ($inText && $part !== '') {
                $parts[$i] = (string) preg_replace(self::TOGETHER, '<span style="white-space:nowrap">$0</span>', $part);
            }
        }

        return new HtmlString(implode('', $parts));
    }
}
