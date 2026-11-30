<?php

declare(strict_types=1);

// PHPStan's own baseline (phpstan-baseline.php). normalize: type-coverage and complexity entries keep
// identifier, path and count, since their numbers are not part of the finding. compare: exit 1 when an entry of
// <new> occurs more often than in <old>. Usage: php phpstan-baseline.php normalize|compare|total.

/** @return array<string, int> "identifier|path|field|message" => count, field being message or rawMessage */
function entries(string $file): array
{
    if (! is_file($file)) {
        return [];
    }
    $config = require $file;
    $root = dirname(realpath($file) ?: $file).'/';
    $entries = [];
    foreach ($config['parameters']['ignoreErrors'] ?? [] as $e) {
        $path = str_replace($root, '', (string) ($e['path'] ?? ''));
        $identifier = (string) ($e['identifier'] ?? '');
        $field = isset($e['rawMessage']) ? 'rawMessage' : (isset($e['message']) ? 'message' : '');
        // Type-coverage messages carry tree-wide totals and complexity messages a score that drifts with
        // the analyser's state: both are kept by rule, file and count, so a number is never a new finding.
        if (str_starts_with($identifier, 'typeCoverage.') || str_starts_with($identifier, 'complexity.')) {
            $field = '';
        }
        $key = $identifier.'|'.$path.'|'.$field.'|'.($field === '' ? '' : $e[$field]);
        $entries[$key] = ($entries[$key] ?? 0) + (int) ($e['count'] ?? 1);
    }

    return $entries;
}

/** @param array<string, int> $entries */
function write(string $file, array $entries): void
{
    ksort($entries);
    $php = "<?php declare(strict_types = 1);\n\n\$ignoreErrors = [];\n";
    foreach ($entries as $key => $count) {
        [$identifier, $path, $field, $message] = explode('|', $key, 4);
        $php .= "\$ignoreErrors[] = [\n";
        if ($field !== '') {
            $php .= "\t'{$field}' => ".var_export($message, true).",\n";
        }
        $php .= "\t'identifier' => ".var_export($identifier, true).",\n";
        $php .= "\t'count' => {$count},\n";
        $php .= "\t'path' => __DIR__ . ".var_export('/'.$path, true).",\n];\n";
    }
    $php .= "\nreturn ['parameters' => ['ignoreErrors' => \$ignoreErrors]];\n";
    file_put_contents($file, $php);
}

[, $command, $first, $second] = $argv + [null, null, '', ''];
switch ($command) {
    case 'normalize':
        write($first, entries($first));
        exit(0);

    case 'compare':
        $old = entries($first);
        $grown = 0;
        foreach (entries($second) as $key => $count) {
            if ($count > ($old[$key] ?? 0)) {
                fwrite(STDERR, "    phpstan baseline grew: {$key} (".($old[$key] ?? 0)." -> {$count})\n");
                $grown++;
            }
        }
        exit($grown === 0 ? 0 : 1);

    case 'total':
        echo array_sum(entries($first)), "\n";
        exit(0);

    default:
        fwrite(STDERR, "usage: php phpstan-baseline.php normalize <file> | compare <old> <new> | total <file>\n");
        exit(2);
}
