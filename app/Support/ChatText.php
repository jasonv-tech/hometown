<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Chat text shown outside the conversation: a list of threads, a notification.
 * Replies are written in markdown for the chat itself; out here the text is
 * plain, and a cut falls between words.
 */
final class ChatText
{
    /**
     * A conversation named by what the customer first asked. Long enough for the
     * conversation's own header; a narrow list cuts it to its width.
     */
    public static function title(?string $firstAsk): string
    {
        $plain = self::plain((string) $firstAsk);

        return $plain === '' ? 'New conversation' : Str::limit($plain, 90, '…', preserveWords: true);
    }

    /**
     * One line of a message: plain text, cut at a word. Homie's older replies called every pro "background-checked,
     * insured", which the team does not check; a preview shown today says what the team does. The conversation itself
     * keeps what was said.
     */
    public static function preview(?string $content, int $length = 90): string
    {
        $text = (string) preg_replace('/\bbackground[- ]checked,?\s+(?:and\s+)?insured\s+(professionals?|pros?)\b/iu', 'verified $1', self::plain((string) $content));

        return Str::limit($text, $length, '…', preserveWords: true);
    }

    private static function plain(string $text): string
    {
        $text = PlainText::fromMarkdown($text);
        // The assistant names the company as [Hometown Workforce]; out here it is a plain name.
        $text = (string) preg_replace('/\[([^\]]+)\]/u', '$1', $text);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
