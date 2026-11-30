<?php

declare(strict_types=1);

// The ratchet behind gate.sh: fingerprints "file|rule|message", without the line, one per line on
// stdin, against .github/quality-baseline.json. Commands and usage: docs/runbooks/calidad.md.

const BASELINE = __DIR__.'/../../.github/quality-baseline.json';

/** @return array<string, array<string, int>> */
function readBaseline(): array
{
    if (! is_file(BASELINE)) {
        return [];
    }
    $decoded = json_decode((string) file_get_contents(BASELINE), true, 512, JSON_THROW_ON_ERROR);

    return is_array($decoded) ? $decoded : [];
}

/** @param array<string, array<string, int>> $baseline */
function writeBaseline(array $baseline): void
{
    ksort($baseline);
    foreach ($baseline as &$entries) {
        ksort($entries);
    }
    file_put_contents(BASELINE, json_encode($baseline, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
}

/** @return array<string, int> */
function readFindings(): array
{
    $counts = [];
    foreach (explode("\n", (string) stream_get_contents(STDIN)) as $line) {
        $line = trim($line);
        if ($line !== '') {
            $counts[$line] = ($counts[$line] ?? 0) + 1;
        }
    }

    return $counts;
}

/** @param array<string, int> $findings */
function report(string $key, array $findings, string $why): int
{
    $total = array_sum($findings);
    if ($total === 0) {
        return 0;
    }
    fwrite(STDERR, "  {$key}: {$total} {$why}\n");
    foreach (array_slice($findings, 0, 20, true) as $fingerprint => $count) {
        fwrite(STDERR, "    {$fingerprint}".($count > 1 ? " (x{$count})" : '')."\n");
    }

    return $total === 0 ? 0 : 1;
}

[, $command, $key] = $argv + [null, null, null];

/**
 * ESLint fingerprints as fingerprints.php writes them since E3 B6: counts in size and complexity
 * messages read N, and react-hooks messages keep their first 80 characters. An older baseline is read
 * the same way, so the comparison never sees a renamed fingerprint as a new one.
 *
 * @param  array<string, int>  $entries
 * @return array<string, int>
 */
function normalizeEslint(array $entries): array
{
    $sizes = ['max-lines', 'max-lines-per-function', 'complexity', 'max-depth', 'max-params', 'max-statements', 'max-nested-callbacks'];
    $out = [];
    foreach ($entries as $fingerprint => $count) {
        [$path, $rule, $message] = explode('|', (string) $fingerprint, 3) + ['', '', ''];
        if (in_array($rule, $sizes, true)) {
            $message = (string) preg_replace('/\d+/', 'N', $message);
        } elseif (str_starts_with($rule, 'react-hooks/')) {
            $message = rtrim(mb_substr($message, 0, 80));
        }
        $key = "{$path}|{$rule}|{$message}";
        $out[$key] = ($out[$key] ?? 0) + (int) $count;
    }

    return $out;
}

// grown <old baseline file>: every fingerprint of the current baseline against an older copy of it.
if ($command === 'grown' && is_string($key) && is_file($key)) {
    $old = json_decode((string) file_get_contents($key), true, 512, JSON_THROW_ON_ERROR);
    $old['eslint'] = normalizeEslint(is_array($old['eslint'] ?? null) ? $old['eslint'] : []);
    $grew = 0;
    foreach (readBaseline() as $tool => $entries) {
        foreach ($entries as $fingerprint => $count) {
            if ($count > ($old[$tool][$fingerprint] ?? 0)) {
                fwrite(STDERR, "  .github/quality-baseline.json grew: {$tool}: {$fingerprint}\n");
                $grew = 1;
            }
        }
    }
    exit($grew);
}
if (! in_array($command, ['init', 'check', 'touched', 'lower', 'count'], true) || ! is_string($key) || $key === '') {
    fwrite(STDERR, "usage: php baseline.php init|check|touched|lower|count <key> [touched-list] | grown <old-file>\n");
    exit(2);
}

$baseline = readBaseline();
$known = $baseline[$key] ?? [];

if ($command === 'count') {
    echo array_sum($known), "\n";
    exit(0);
}

$findings = readFindings();

if ($command === 'init') {
    if (array_key_exists($key, $baseline)) {
        fwrite(STDERR, "  {$key}: a baseline already exists; use gate.sh --lower-baselines\n");
        exit(1);
    }
    $baseline[$key] = $findings;
    writeBaseline($baseline);
    fwrite(STDERR, "  {$key}: baseline created with ".array_sum($findings)." finding(s)\n");
    exit(0);
}

if (! array_key_exists($key, $baseline)) {
    fwrite(STDERR, "  {$key}: no baseline; create it with: php scripts/quality/baseline.php init {$key}\n");
    exit(2);
}

$grown = [];
foreach ($findings as $fingerprint => $count) {
    if ($count > ($known[$fingerprint] ?? 0)) {
        $grown[$fingerprint] = $count - ($known[$fingerprint] ?? 0);
    }
}

if ($command === 'check') {
    exit(report($key, $grown, 'finding(s) above the baseline'));
}

if ($command === 'touched') {
    // A finding belongs to the change when its file, or the file it names (a clone's twin, an
    // import's target), is one the change touches. The rest of the tree must not grow either.
    $list = $argv[3] ?? '';
    $touched = array_flip(array_filter(array_map('trim', is_file($list) ? file($list) ?: [] : [])));
    $inTouched = array_filter($findings, static function (string $fingerprint) use ($touched): bool {
        [$file, , $message] = explode('|', $fingerprint, 3) + ['', '', ''];

        return isset($touched[$file]) || isset($touched[$message]);
    }, ARRAY_FILTER_USE_KEY);
    // Old debt in a touched file stays in the baseline and only goes down; nothing new may appear.
    $newInChange = report($key, array_intersect_key($grown, $inTouched), 'new finding(s) in files this change touches');
    $aboveBaseline = report($key, array_diff_key($grown, $inTouched), 'finding(s) above the baseline elsewhere');
    exit(max($newInChange, $aboveBaseline));
}

if ($grown !== []) {
    report($key, $grown, 'finding(s) above the baseline; the baseline only goes down');
    exit(1);
}
$baseline[$key] = $findings;
writeBaseline($baseline);
fwrite(STDERR, "  {$key}: baseline ".array_sum($known).' -> '.array_sum($findings)."\n");
exit(0);
