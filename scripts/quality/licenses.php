<?php

declare(strict_types=1);

// Licenses of the production Composer packages (standard 06, gate Q12): each must be on the allowed list, or
// offer an allowed option, or be the one approved exception (dompdf/*, LGPL, used unmodified).

const ALLOWED = ['MIT', 'BSD-2-Clause', 'BSD-3-Clause', 'Apache-2.0', 'ISC', '0BSD', 'Zlib', 'CC0-1.0'];
const EXCEPTIONS = ['dompdf/' => ['LGPL-2.1', 'LGPL-2.1-only', 'LGPL-2.1-or-later', 'LGPL-3.0-or-later']];

$report = json_decode((string) stream_get_contents(STDIN), true);
$failed = 0;
foreach (($report['dependencies'] ?? []) as $package => $info) {
    if (str_starts_with((string) $package, 'hometown/')) {
        continue;
    }
    $licenses = (array) ($info['license'] ?? []);
    $options = array_merge(...array_map(static fn (string $l): array => preg_split('/\s+OR\s+/', trim($l, '()')) ?: [], $licenses));
    $allowed = array_intersect($options, ALLOWED) !== [];
    foreach (EXCEPTIONS as $prefix => $permitted) {
        $allowed = $allowed || (str_starts_with((string) $package, $prefix) && array_intersect($options, $permitted) !== []);
    }
    if (! $allowed) {
        echo "{$package}: ".($licenses === [] ? 'no license' : implode(', ', $licenses))."\n";
        $failed = 1;
    }
}
exit($failed);
