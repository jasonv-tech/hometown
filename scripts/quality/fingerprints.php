<?php

declare(strict_types=1);

// Turns one tool's raw output (stdin) into fingerprints "file|rule|message", relative to the
// repository root and without line numbers. Exit 2 when the output cannot be read, so a tool that
// crashed never reads as clean. Usage: php fingerprints.php <tool> < output.

$root = realpath(__DIR__.'/../..').'/';
$raw = (string) stream_get_contents(STDIN);
$tool = $argv[1] ?? '';

$unreadable = static function (string $why): never {
    fwrite(STDERR, "unreadable output: {$why}\n");
    exit(2);
};
// Exported copy (copy/app__Foo.php.en.md) is reported against the source it came from.
$relative = static function (string $path) use ($root): string {
    $path = str_starts_with($path, $root) ? substr($path, strlen($root)) : ltrim($path, './');
    // A dependency is named from node_modules/ on, wherever that folder lives on this machine.
    if (($at = strpos($path, 'node_modules/')) !== false) {
        return substr($path, $at);
    }
    if (preg_match('#^copy/(.+)\.(en|es)\.md$#', $path, $m) === 1) {
        return str_replace('__', '/', $m[1]);
    }

    return $path;
};
// TypeScript prints a union's members in whatever order it met them, so each union is sorted.
$sortUnion = static function (string $type): string {
    $members = [];
    $depth = 0;
    $current = '';
    foreach (str_split($type) as $i => $char) {
        $arrow = $char === '>' && ($type[$i - 1] ?? '') === '=';
        $depth += $arrow ? 0 : match ($char) {
            '<', '(', '[', '{' => 1, '>', ')', ']', '}' => -1, default => 0
        };
        $current .= $char;
        if ($depth === 0 && str_ends_with($current, ' | ')) {
            $members[] = substr($current, 0, -3);
            $current = '';
        }
    }
    $members[] = $current;
    sort($members);

    return implode(' | ', $members);
};
$clean = static function (string $text) use ($root, $sortUnion): string {
    $text = (string) preg_replace_callback('/`([^`]*)`/', static fn (array $m): string => '`'.$sortUnion($m[1]).'`', str_replace($root, '', $text));

    return trim((string) preg_replace('/\s+/', ' ', str_replace('|', '/', $text)));
};
$lines = static fn (string $text): array => array_values(array_filter(array_map('trim', explode("\n", $text)), static fn (string $l): bool => $l !== ''));

/** @return array<mixed> */
$json = static function (string $text) use ($unreadable, $tool): array {
    $start = strcspn($text, '{[');
    $decoded = json_decode(substr($text, $start), true);

    return is_array($decoded) ? $decoded : $unreadable("{$tool} did not print JSON");
};

$out = [];
// A size or complexity rule names the count, and a react-hooks rule quotes the code around it: both
// change with any edit to the function, so the fingerprint keeps the rule and not the number or code.
$eslintMessage = static function (string $rule, string $message): string {
    if (in_array($rule, ['max-lines', 'max-lines-per-function', 'complexity', 'max-depth', 'max-params', 'max-statements', 'max-nested-callbacks'], true)) {
        return (string) preg_replace('/\d+/', 'N', $message);
    }

    return str_starts_with($rule, 'react-hooks/') ? rtrim(mb_substr($message, 0, 80)) : $message;
};

switch ($tool) {
    case 'files':
        foreach ($lines($raw) as $file) {
            $out[] = $relative($file).'|format|unformatted';
        }
        break;

    case 'pint':
        foreach (($json($raw)['files'] ?? []) as $file) {
            foreach ((array) ($file['fixers'] ?? []) as $fixer) {
                $out[] = $relative((string) ($file['path'] ?? '')).'|'.$fixer.'|pint';
            }
        }
        break;

    case 'phpcs':
        foreach (($json($raw)['files'] ?? []) as $file => $info) {
            foreach (($info['messages'] ?? []) as $m) {
                $out[] = $relative((string) $file).'|'.$m['source'].'|'.$clean(preg_replace('/\d+/', 'N', (string) $m['message']) ?? '');
            }
        }
        break;

    case 'rector':
        foreach (($json($raw)['file_diffs'] ?? []) as $diff) {
            foreach (($diff['applied_rectors'] ?? []) as $rector) {
                $out[] = $relative((string) $diff['file']).'|rector|'.$rector;
            }
        }
        break;

    case 'eslint':
        foreach ($json($raw) as $file) {
            foreach (($file['messages'] ?? []) as $m) {
                $rule = (string) ($m['ruleId'] ?? 'parse');
                $out[] = $relative((string) $file['filePath']).'|'.$rule.'|'.$eslintMessage($rule, $clean((string) $m['message']));
            }
        }
        break;

    case 'phpstan':
        $report = $json($raw);
        foreach (($report['files'] ?? []) as $file => $info) {
            foreach (($info['messages'] ?? []) as $m) {
                $out[] = $relative((string) $file).'|'.($m['identifier'] ?? 'phpstan').'|'.$clean((string) $m['message']);
            }
        }
        foreach (($report['errors'] ?? []) as $error) {
            $out[] = 'phpstan.neon.dist|phpstan|'.$clean((string) $error);
        }
        break;

    case 'tsc':
        foreach ($lines($raw) as $line) {
            if (preg_match('/^(.+?)\(\d+,\d+\): error (TS\d+): (.*)$/', $line, $m) === 1) {
                $out[] = $relative($m[1]).'|'.$m[2].'|'.$clean($m[3]);
            } elseif (preg_match('/^error (TS\d+): (.*)$/', $line, $m) === 1) {
                $out[] = 'tsconfig.json|'.$m[1].'|'.$clean($m[2]);
            }
        }
        break;

    case 'knip':
        foreach (($json($raw)['issues'] ?? []) as $issue) {
            foreach ($issue as $type => $items) {
                if ($type === 'file' || ! is_array($items)) {
                    continue;
                }
                foreach ($items as $item) {
                    $names = isset($item['name']) ? [$item['name']] : array_column(is_array($item) ? $item : [], 'name');
                    foreach ($names as $name) {
                        $out[] = $relative((string) $issue['file']).'|knip:'.$type.'|'.$name;
                    }
                }
            }
        }
        break;

    case 'depcruise':
        foreach (($json($raw)['summary']['violations'] ?? []) as $v) {
            $out[] = $relative((string) $v['from']).'|depcruise:'.$v['rule']['name'].'|'.$relative((string) $v['to']);
        }
        break;

    case 'deptrac':
        foreach (($json($raw)['files'] ?? []) as $file => $info) {
            foreach (($info['messages'] ?? []) as $m) {
                $out[] = $relative((string) $file).'|deptrac|'.$clean(preg_replace('/\s*\(.*?\)\s*$/', '', (string) $m['message']) ?? '');
            }
        }
        break;

    case 'jscpd':
        foreach (($json($raw)['duplicates'] ?? []) as $d) {
            $pair = [$relative((string) $d['firstFile']['name']), $relative((string) $d['secondFile']['name'])];
            sort($pair);
            $out[] = $pair[0].'|jscpd|'.$pair[1];
        }
        break;

    case 'classleak':
        $report = $json($raw);
        foreach ([...($report['unused_parent_less_classes'] ?? []), ...($report['unused_classes_with_parents'] ?? []), ...($report['unused_traits'] ?? [])] as $class) {
            $out[] = $relative((string) $class['file_path']).'|class-leak|'.$class['class'];
        }
        break;

    case 'cda':
        $kind = '';
        foreach ($lines((string) preg_replace('/\e\[[\d;]*m/', '', $raw)) as $line) {
            if (preg_match('/^Found \d+ (.+?)!$/', $line, $m) === 1) {
                // "1 unused dependency", "2 unused dependencies": one fingerprint whatever the count.
                $kind = (string) preg_replace(['/\bdependencies\b/', '/\bclasses\b/', '/\bfunctions\b/'], ['dependency', 'class', 'function'], $m[1]);
            } elseif ($kind !== '' && preg_match('/^•\s+(\S+)/u', $line, $m) === 1) {
                $out[] = 'composer.json|composer-dependency-analyser|'.$kind.': '.$m[1];
            }
        }
        break;

    case 'vale':
        foreach ($json($raw) as $file => $alerts) {
            foreach ((array) $alerts as $a) {
                $out[] = $relative((string) $file).'|'.$a['Check'].'|'.$clean((string) $a['Match']);
            }
        }
        break;

    case 'lines':
        foreach ($lines($raw) as $line) {
            $out[] = $line;
        }
        break;

    default:
        fwrite(STDERR, "unknown tool: {$tool}\n");
        exit(2);
}

foreach ($out as $fingerprint) {
    if (str_starts_with($fingerprint, '|')) {
        $unreadable("a {$tool} finding without a file: {$fingerprint}");
    }
}
echo implode("\n", $out), $out === [] ? '' : "\n";
