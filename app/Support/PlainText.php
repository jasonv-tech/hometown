<?php

declare(strict_types=1);

namespace App\Support;

final class PlainText
{
    /**
     * Flatten lightweight markdown to human-readable plain text for surfaces that can't render it: push bodies,
     * notification previews, email intros. Stored message content is never altered, this is presentation only.
     */
    public static function fromMarkdown(string $text): string
    {
        $out = $text;

        // Fenced/inline code: drop the backticks, keep the code.
        $out = preg_replace('/```[a-zA-Z0-9]*\n?(.*?)```/s', '$1', $out) ?? $out;
        $out = preg_replace('/`([^`]+)`/', '$1', $out) ?? $out;

        // Images and links: keep the visible label / alt text.
        $out = preg_replace('/!\[([^\]]*)\]\([^)]*\)/', '$1', $out) ?? $out;
        $out = preg_replace('/\[([^\]]+)\]\([^)]*\)/', '$1', $out) ?? $out;

        // Bold/italic/strikethrough markers (**, __, *, _, ~~).
        $out = preg_replace('/(\*\*|__)(.*?)\1/s', '$2', $out) ?? $out;
        $out = preg_replace('/(\*|_)(.*?)\1/s', '$2', $out) ?? $out;
        $out = preg_replace('/~~(.*?)~~/s', '$1', $out) ?? $out;

        // Line-leading syntax: headings, blockquotes, bullets, numbered lists.
        $out = preg_replace('/^\s{0,3}#{1,6}\s+/m', '', $out) ?? $out;
        $out = preg_replace('/^\s{0,3}>\s?/m', '', $out) ?? $out;
        $out = preg_replace('/^\s{0,3}[-*+]\s+/m', '', $out) ?? $out;
        $out = preg_replace('/^\s{0,3}\d+\.\s+/m', '', $out) ?? $out;

        // Collapse runs of blank lines and trim.
        $out = preg_replace('/\n{3,}/', "\n\n", $out) ?? $out;

        return trim($out);
    }
}
