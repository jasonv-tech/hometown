<?php

declare(strict_types=1);

namespace App\Services\Help;

/**
 * Small Markdown to HTML converter that caches `articles.body_html` when the admin CMS saves an article: headings,
 * paragraphs, bullet lists, bold, inline code and links. More in docs/internal/audit/HelpMarkdown.md.
 */
final class HelpMarkdown
{
    public static function toHtml(string $md): string
    {
        $html = '';
        $open = '';
        foreach (explode("\n", str_replace("\r\n", "\n", $md)) as $line) {
            [$tag, $text] = self::lineOf(trim($line));
            // A list item sits in a list and a line of text in a paragraph; anything else closes what was open.
            $container = ['li' => 'ul', 'p' => 'p'][$tag] ?? '';
            $html .= $open !== $container ? self::switchFrom($open, $container) : ($tag === 'p' ? ' ' : '');
            $open = $container;
            $html .= self::element($tag, $text);
        }

        return $html.($open === '' ? '' : "</{$open}>");
    }

    private static function switchFrom(string $open, string $container): string
    {
        return ($open === '' ? '' : "</{$open}>").($container === '' ? '' : "<{$container}>");
    }

    private static function element(string $tag, string $text): string
    {
        return match ($tag) {
            '' => '',
            'p' => self::inline($text),
            default => "<{$tag}>".self::inline($text)."</{$tag}>",
        };
    }

    /** @return array{string, string} the tag a line is written as and its text; a blank line has neither */
    private static function lineOf(string $line): array
    {
        if ($line === '') {
            return ['', ''];
        }

        foreach (['/^### (.+)$/' => 'h3', '/^## (.+)$/' => 'h2', '/^# (.+)$/' => 'h1', '/^[-*] (.+)$/' => 'li'] as $pattern => $tag) {
            if (preg_match($pattern, $line, $m) === 1) {
                return [$tag, $m[1]];
            }
        }

        return ['p', $line];
    }

    private static function inline(string $s): string
    {
        $s = e($s);
        $s = (string) preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $s);
        $s = (string) preg_replace('/(?<![\w\/])`([^`]+)`/', '<code>$1</code>', $s);
        // [text](url), only http(s) and root-relative links are allowed
        $s = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', function (array $m): string {
            $url = $m[2];
            $isSafe = preg_match('#^(https?://|/)#i', $url) === 1;
            if (! $isSafe) {
                return e($m[1]);
            }

            return '<a href="'.e($url).'">'.$m[1].'</a>';
        }, $s);

        return (string) $s;
    }
}
