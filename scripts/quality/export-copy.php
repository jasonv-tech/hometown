<?php

declare(strict_types=1);

// Writes the public copy Vale cannot read in place to Markdown, one "<source>.<en|es>.md" per source
// and language, so a finding names its source. Usage: php export-copy.php <dir> [app-arb-dir].

$root = realpath(__DIR__.'/../..');
$out = rtrim($argv[1] ?? '', '/');
if ($out === '' || $root === false) {
    fwrite(STDERR, "usage: php export-copy.php <dir> [app-arb-dir]\n");
    exit(2);
}
@mkdir($out, 0777, true);

$write = static function (string $source, string $language, array $strings) use ($out): void {
    $strings = array_values(array_filter(array_map(static fn ($s): string => trim(strip_tags((string) $s)), $strings), static fn (string $s): bool => $s !== '' && preg_match('/[A-Za-zÁÉÍÓÚáéíóúñÑ]{2}/u', $s) === 1));
    if ($strings === []) {
        return;
    }
    $name = str_replace('/', '__', $source).'.'.$language.'.md';
    // The source path rides in a comment: as a heading, Vale judged the path's capitalization.
    file_put_contents("{$out}/{$name}", '<!-- '.$source." -->\n\n".implode("\n\n", $strings)."\n");
};

$flatten = static function (array $values) use (&$flatten): array {
    $flat = [];
    foreach ($values as $value) {
        $flat = is_array($value) ? [...$flat, ...$flatten($value)] : [...$flat, (string) $value];
    }

    return $flat;
};

foreach (glob("{$root}/lang/*/*.php") ?: [] as $file) {
    $language = basename(dirname($file));
    $write('lang/'.$language.'/'.basename($file), $language === 'es' ? 'es' : 'en', $flatten((array) require $file));
}

$bladeText = static function (string $source): array {
    $source = (string) preg_replace(['/\{\{--.*?--\}\}/s', '/@(php|verbatim).*?@end\1/s', '/<(script|style)\b.*?<\/\1>/is', '/\{\{.*?\}\}|\{!!.*?!!\}/s', '/@\w+(\([^)]*\))?/'], ' ', $source);

    return preg_split('/\s*\n\s*\n\s*|<\/?(p|h\d|li|td|th|div|span|a|button|label|title)\b[^>]*>/i', $source) ?: [];
};
$views = [
    ...glob("{$root}/resources/views/{errors,legal,web,email,emails}/**/*.blade.php", GLOB_BRACE) ?: [],
    ...glob("{$root}/resources/views/{errors,legal,web,email,emails}/*.blade.php", GLOB_BRACE) ?: [],
    ...glob("{$root}/resources/views/{privacy-policy,terms-of-service,community-guidelines,support,account-deletion*}.blade.php", GLOB_BRACE) ?: [],
];
foreach (array_unique($views) as $file) {
    $write(substr($file, strlen($root) + 1), 'en', $bladeText((string) file_get_contents($file)));
}

foreach (glob("{$root}/app/Mail/{,*/}*.php", GLOB_BRACE) ?: [] as $file) {
    preg_match_all("/subject:\s*'((?:[^'\\\\]|\\\\.)*)'|->subject\(\s*'((?:[^'\\\\]|\\\\.)*)'/", (string) file_get_contents($file), $m);
    $write(substr($file, strlen($root) + 1), 'en', array_filter([...$m[1], ...$m[2]]));
}

$problem = "{$root}/app/Exceptions/PublicApi/Problem.php";
if (is_file($problem)) {
    preg_match_all("/'[a-z_]+' => \[\d+, '([^']+)'\]/", (string) file_get_contents($problem), $titles);
    $details = [];
    foreach (array_filter(["{$root}/app", "{$root}/packages/hometown/intelligence/src"], is_dir(...)) as $dir) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir)) as $file) {
            if (str_ends_with((string) $file, '.php')) {
                preg_match_all("/Problem::make\(\s*'[a-z_]+',\s*'((?:[^'\\\\]|\\\\.)*)'/", (string) file_get_contents((string) $file), $m);
                $details = [...$details, ...$m[1]];
            }
        }
    }
    $write('app/Exceptions/PublicApi/Problem.php', 'en', [...$titles[1], ...$details]);
}

$contract = json_decode((string) @file_get_contents("{$root}/public/openapi/v1.json"), true);
if (is_array($contract)) {
    $texts = [];
    array_walk_recursive($contract, static function ($value, $key) use (&$texts): void {
        if (in_array($key, ['summary', 'description', 'title'], true) && is_string($value)) {
            $texts[] = $value;
        }
    });
    $write('public/openapi/v1.json', 'en', $texts);
}

// The app's strings live in its own repository: exported only when its ARB folder is named, and a
// named folder with no ARB file is an error, never a quiet skip.
$arbDir = $argv[2] ?? null;
$arbFiles = $arbDir === null ? [] : (glob("{$arbDir}/*.arb") ?: []);
if ($arbDir !== null && $arbFiles === []) {
    fwrite(STDERR, "no .arb file in {$arbDir}\n");
    exit(2);
}
foreach ($arbFiles as $file) {
    $strings = array_filter((array) json_decode((string) file_get_contents($file), true), static fn ($v, $k): bool => is_string($v) && ! str_starts_with((string) $k, '@'), ARRAY_FILTER_USE_BOTH);
    $write('app/'.basename($file), str_contains(basename($file), '_es') ? 'es' : 'en', $strings);
}
