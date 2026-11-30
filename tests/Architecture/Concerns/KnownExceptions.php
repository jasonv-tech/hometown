<?php

declare(strict_types=1);

namespace Tests\Architecture\Concerns;

/** Findings an architecture rule already had when it was written: the list only shrinks. */
trait KnownExceptions
{
    /** @param list<string> $found */
    protected function assertOnlyKnown(string $rule, array $found): void
    {
        $file = base_path("tests/Architecture/fixtures/{$rule}.txt");
        $lines = is_file($file) ? file($file) : false;
        $known = $lines === false ? [] : array_values(array_filter(array_map(trim(...), $lines), static fn (string $line): bool => $line !== '' && ! str_starts_with($line, '#')));
        $found = array_values(array_unique($found));

        $new = array_values(array_diff($found, $known));
        $fixed = array_values(array_diff($known, $found));

        $this->assertSame([], $new, "{$rule}: new finding(s). Fix them; the known list only shrinks.");
        // The open tree lacks the marketplace, so its entries look fixed; the full tree keeps the list honest.
        if (getenv('FOSS_ONLY') === '1') {
            return;
        }

        $this->assertSame([], $fixed, "{$rule}: no longer found; remove them from tests/Architecture/fixtures/{$rule}.txt.");
    }
}
