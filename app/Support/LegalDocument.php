<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

/**
 * One legal text from docs/legal as its page shows it: the title is the file's own first heading, the version and
 * effective date come out of the body into one line, and every section heading gets an anchor for the contents list.
 */
final readonly class LegalDocument
{
    /** @param list<array{id: string, label: string}> $sections */
    private function __construct(
        public string $title,
        public ?string $version,
        public ?string $effective,
        public string $html,
        public array $sections,
    ) {}

    public static function read(string $file): self
    {
        $markdown = ltrim((string) file_get_contents(base_path('docs/legal/'.$file)));
        $title = preg_match('/\A#\s+([^\n]+)\n/', $markdown, $heading) === 1 ? trim($heading[1]) : '';
        $version = self::field($markdown, 'Version|Versión');
        $effective = self::field($markdown, 'Effective|Vigencia');
        $body = (string) preg_replace(['/\A#\s[^\n]*\n/', '/^(Version|Versión|Effective|Vigencia):[^\n]*\n/mu'], '', $markdown);
        $html = Str::markdown($body, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
        $sections = [];
        $html = (string) preg_replace_callback('/<h2>(.*?)<\/h2>/s', static function (array $match) use (&$sections): string {
            $label = html_entity_decode(strip_tags($match[1]), ENT_QUOTES | ENT_HTML5);
            $id = Str::slug($label);
            $sections[] = ['id' => $id, 'label' => $label];

            return '<h2 id="'.e($id).'">'.$match[1].'</h2>';
        }, $html);
        // A wide table scrolls inside its own box on a phone, and every table spans the column.
        $html = str_replace(['<table>', '</table>'], ['<div class="site-doc-table"><table>', '</table></div>'], $html);

        return new self($title, $version, $effective, $html, $sections);
    }

    private static function field(string $markdown, string $names): ?string
    {
        return preg_match('/^(?:'.$names.'):\s*([^\n]+)$/mu', $markdown, $match) === 1 && isset($match[1]) ? trim($match[1]) : null;
    }
}
