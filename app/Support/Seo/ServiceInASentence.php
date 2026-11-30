<?php

declare(strict_types=1);

namespace App\Support\Seo;

/**
 * A service named mid-sentence: "list prices for gutter cleaning", but "AC
 * installation" and "IT & networking", since an acronym keeps its capitals.
 * Lowercasing the whole name made the pages say "ac installation".
 */
final class ServiceInASentence
{
    public static function of(string $name): string
    {
        return (string) preg_replace_callback('/\b(\p{Lu})(\p{Ll})/u', fn (array $m): string => mb_strtolower($m[1]).$m[2], $name);
    }
}
