<?php

declare(strict_types=1);

// Every repository path, class or method, artisan command and environment variable named in
// backticks in the docs must exist. One fingerprint "doc|doc-symbols|symbol" per missing name.
// Usage: php doc-symbols.php <artisan-list-file> <doc>...

$root = realpath(__DIR__.'/../..').'/';
$commands = array_flip(array_map('trim', file($argv[1] ?? '') ?: []));
$namespaces = array_flip(array_map(static fn (string $c): string => explode(':', $c)[0], array_keys($commands)));
$docs = array_slice($argv, 2);

$envKeys = [];
foreach (['.env.example', '.env.community.example'] as $file) {
    foreach (is_file($root.$file) ? file($root.$file) ?: [] : [] as $line) {
        if (preg_match('/^([A-Z][A-Z0-9_]+)=/', $line, $m) === 1) {
            $envKeys[$m[1]] = true;
        }
    }
}
foreach (glob($root.'config/*.php') ?: [] as $file) {
    preg_match_all("/env\('([A-Z0-9_]+)'/", (string) file_get_contents($file), $m);
    foreach ($m[1] as $key) {
        $envKeys[$key] = true;
    }
}

foreach ([...glob($root.'tests/Playwright/*.ts') ?: [], ...glob($root.'*.config.ts') ?: []] as $file) {
    preg_match_all('/process\.env\.([A-Z0-9_]+)/', (string) file_get_contents($file), $m);
    foreach ($m[1] as $key) {
        $envKeys[$key] = true;
    }
}

foreach ([...glob($root.'scripts/*/*.sh') ?: [], ...glob($root.'scripts/*/*/*.sh') ?: []] as $file) {
    preg_match_all('/^\s*([A-Z][A-Z0-9_]+)=/m', (string) file_get_contents($file), $m);
    foreach ($m[1] as $key) {
        $envKeys[$key] = true;
    }
}

// A path git ignores (build output, local tools) is a fair reference that a fresh clone lacks.
$ignored = static function (string $path) use ($root): bool {
    exec('git -C '.escapeshellarg($root).' check-ignore -q --no-index '.escapeshellarg($path), $output, $status);

    return $status === 0;
};

$classFiles = [];
foreach (array_filter([$root.'app', $root.'packages/hometown/intelligence/src'], is_dir(...)) as $dir) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir)) as $file) {
        if (str_ends_with((string) $file, '.php')) {
            $classFiles[basename((string) $file, '.php')][] = (string) $file;
        }
    }
}

$missing = static function (string $symbol) use ($root, $commands, $namespaces, $envKeys, $classFiles, $ignored): bool {
    if (preg_match('/\{[^}]*[^a-z_}-][^}]*\}|AAAA|YYYY|^(bootstrap\/cache|storage)\//u', $symbol) === 1 || preg_match('/:\{/', $symbol) === 1) {
        return false;
    }
    if (preg_match('#^(app|bootstrap|config|database|deploy|docs|lang|public|resources|routes|scripts|tests|packages)/[\w./@{},*-]*$#', $symbol) === 1) {
        $path = (string) preg_replace(['#[:\#].*$#', '/\{[a-z_-]+\}/'], ['', '*'], $symbol);

        if (str_contains($path, '{') || str_contains($path, '*')) {
            return glob($root.$path, GLOB_BRACE) === [];
        }

        return ! file_exists($root.$path) && ! $ignored($path);
    }
    if (preg_match('/^(php artisan )?([a-z][\w-]*):([\w:-]+)/', $symbol, $m) === 1 && ($m[1] !== '' || isset($namespaces[$m[2]]))) {
        return ! isset($commands[$m[2].':'.$m[3]]);
    }
    if (preg_match('/^([A-Z][A-Za-z0-9]+)::([a-zA-Z_]\w*)\(?\)?$/', $symbol, $m) === 1) {
        if (! isset($classFiles[$m[1]])) {
            return true;
        }
        foreach ($classFiles[$m[1]] as $file) {
            if (preg_match('/\b(function|const|case)\s+'.preg_quote($m[2], '/').'\b/', (string) file_get_contents($file)) === 1) {
                return false;
            }
        }

        return true;
    }
    if (preg_match('/^[A-Z][A-Z0-9]+(_[A-Z0-9]+)+$/', $symbol) === 1) {
        return ! isset($envKeys[$symbol]);
    }

    return false;
};

foreach ($docs as $doc) {
    $text = (string) preg_replace('/```.*?```/s', '', (string) file_get_contents($doc));
    preg_match_all('/`([^`\n]+)`/', $text, $m);
    foreach (array_unique($m[1]) as $symbol) {
        if ($missing(trim($symbol))) {
            echo str_starts_with((string) realpath($doc), $root) ? substr((string) realpath($doc), strlen($root)) : $doc, '|doc-symbols|', trim($symbol), "\n";
        }
    }
}
