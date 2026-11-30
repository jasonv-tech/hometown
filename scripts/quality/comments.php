<?php

declare(strict_types=1);

// Comment policy (standard 06, section 6.2) for PHP, Blade, CSS, shell, YAML, NEON, INI, XML and Markdown.
// Prints one fingerprint "file|comments|reason" per breach. Usage: php comments.php <file>...

const TAG_LINE = '/^@(param|return|var|property|property-read|method|template|extends|implements|mixin|throws|use|see|deprecated|internal|api|phpcsSuppress|phpstan-[\w-]+)\b/';

/** @return array<string, string> */
function forbidden(): array
{
    return [
        'todo marker' => '/\b(TODO|FIXME|XXX|HACK)\b/',
        'history' => '/\b(used to|no longer|previously|was changed|this fixes|fix for|as of (v?\d|\w+ \d{4}))\b/i',
        'date' => '/\b(20\d\d-\d\d-\d\d|\d{1,2}[ -](jan|feb|mar|apr|may|jun|jul|aug|sep|oct|nov|dec|ene|abr|ago|dic)\w*[ -]20\d\d|(jan|feb|mar|apr|may|jun|jul|aug|sep|oct|nov|dec)\w* \d{1,2},? 20\d\d)\b/i',
        'first person' => '/\b(I|[Ww]e|[Oo]ur|[Uu]s|[Mm]e|[Mm]y)\b/',
        'a conversation or a customer' => '/\b(thread|appointment|ticket|conversation|chat|message)\s+#?\d{2,}\b/i',
        'dash' => '/[\x{2013}\x{2014}]/u',
        'exclamation' => '/!(\s|$)/',
        'emoji' => '/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0F}]/u',
        'a person by name' => personNames(),
        'banner' => '/([=\-*#~_]{4,}|[\x{2500}-\x{257F}]{2,})/u',
        'commented-out code' => '/^\s*(\$\w+\s*(=|->)|return\s.+;|(if|foreach|for|while)\s*\(.+\)\s*\{|\}\s*$|[\w\]\)]\s*;\s*$)/',
    ];
}

// Names of customers and of the people behind them live outside the public tree, in .claude/.
function personNames(): string
{
    static $pattern = null;
    if (is_string($pattern)) {
        return $pattern;
    }
    $file = __DIR__.'/../../.claude/quality/comment-names.txt';
    $names = is_file($file) ? array_filter(array_map('trim', file($file) ?: [])) : [];
    if ($names === []) {
        fwrite(STDERR, "missing or empty {$file}: the rule on names would check nothing\n");
        exit(2);
    }

    $pattern = '/\\b('.implode('|', array_map(static fn (string $n): string => preg_quote($n, '/'), $names)).')\\b/';

    return $pattern;
}

/** @return list<string> */
function prose(string $comment): array
{
    $text = (string) preg_replace(['#^/\*\*?#', '#\*/$#'], '', trim($comment));
    $lines = [];
    foreach (preg_split('/\R/', $text) ?: [] as $line) {
        $line = trim((string) preg_replace('#^(//+|\#+|\*+|;+|<!--|-->)#', '', trim($line)));
        $line = trim((string) preg_replace('#-->$#', '', $line));
        if (preg_match(TAG_LINE, $line) === 1 || str_starts_with($line, 'SPDX-')) {
            continue;
        }
        $lines[] = $line;
    }
    while ($lines !== [] && $lines[array_key_last($lines)] === '') {
        array_pop($lines);
    }
    while ($lines !== [] && $lines[0] === '') {
        array_shift($lines);
    }

    return $lines;
}

/** @param list<string> $blocks @return list<string> */
function breaches(array $blocks): array
{
    $found = [];
    foreach ($blocks as $block) {
        $lines = prose($block);
        if (count($lines) > 3) {
            $found[] = 'longer than 3 lines';
        }
        foreach (forbidden() as $reason => $pattern) {
            foreach ($lines as $line) {
                if (preg_match($pattern, $line) === 1) {
                    $found[] = $reason;
                    break;
                }
            }
        }
    }

    return $found;
}

/** @return list<string> consecutive single-line comments joined into one block */
function phpBlocks(string $source): array
{
    $blocks = [];
    $run = [];
    $lastLine = -2;
    foreach (token_get_all($source) as $token) {
        if (! is_array($token) || $token[0] === T_WHITESPACE) {
            continue;
        }
        [$id, $text, $line] = $token;
        $single = $id === T_COMMENT && ! str_starts_with($text, '/*');
        if ($run !== [] && (! $single || $line !== $lastLine + 1)) {
            $blocks[] = implode("\n", $run);
            $run = [];
        }
        if ($single) {
            $run[] = trim($text);
            $lastLine = $line;
        } elseif ($id === T_DOC_COMMENT || $id === T_COMMENT) {
            $blocks[] = $text;
        }
    }
    if ($run !== []) {
        $blocks[] = implode("\n", $run);
    }

    return $blocks;
}

/** @return list<string> */
function markerBlocks(string $source, string $marker): array
{
    $blocks = [];
    $run = [];
    foreach (preg_split('/\R/', $source) ?: [] as $line) {
        if (preg_match('/^\s*'.preg_quote($marker, '/').'(?!!)/', $line) === 1) {
            $run[] = $line;

            continue;
        }
        if ($run !== []) {
            $blocks[] = implode("\n", $run);
            $run = [];
        }
    }
    if ($run !== []) {
        $blocks[] = implode("\n", $run);
    }

    return $blocks;
}

/** @return list<string> */
function regexBlocks(string $source, string $pattern): array
{
    preg_match_all($pattern, $source, $matches);

    return $matches[0];
}

/** @return list<string> */
function blocksOf(string $file, string $source): array
{
    return match (true) {
        str_ends_with($file, '.blade.php') => regexBlocks($source, '/\{\{--.*?--\}\}/s'),
        str_ends_with($file, '.php') => phpBlocks($source),
        (bool) preg_match('/\.(css|json5|jsonc)$/', $file) => regexBlocks($source, '#/\*.*?\*/#s'),
        (bool) preg_match('/\.(sh|ya?ml|neon|toml)$|(^|\/)\.env[\w.]*\.example$|\.gitignore$/', $file) => markerBlocks($source, '#'),
        (bool) preg_match('/\.ini$/', $file) => markerBlocks($source, ';'),
        (bool) preg_match('/\.(xml|xml\.dist|md)$/', $file) => regexBlocks($source, '/<!--.*?-->/s'),
        default => [],
    };
}

$root = realpath(__DIR__.'/../..').'/';
if (($argv[1] ?? '') === '--blocks') {
    $byFile = [];
    foreach (explode("\n", (string) stream_get_contents(STDIN)) as $line) {
        $block = json_decode($line, true);
        if (is_array($block)) {
            $byFile[(string) $block['file']][] = (string) $block['text'];
        }
    }
    foreach ($byFile as $file => $blocks) {
        $relative = str_starts_with((string) realpath($file), $root) ? substr((string) realpath($file), strlen($root)) : $file;
        foreach (breaches($blocks) as $reason) {
            echo $relative, '|comments|', $reason, "\n";
        }
    }
    exit(0);
}
foreach (array_slice($argv, 1) as $file) {
    $source = (string) @file_get_contents($file);
    $relative = str_starts_with((string) realpath($file), $root) ? substr((string) realpath($file), strlen($root)) : $file;
    foreach (breaches(blocksOf($file, $source)) as $reason) {
        echo $relative, '|comments|', $reason, "\n";
    }
}
