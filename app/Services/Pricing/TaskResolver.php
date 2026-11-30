<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Models\TaskRate;
use Illuminate\Database\Eloquent\Builder;

/**
 * Scope in, one row out, and never a row from another trade. The bug this exists to make impossible: on the 22nd the
 * estimator priced BUILDING a fence off the row for PAINTING one, and quoted $400-800 for a $2,000 job. It was not a
 * missing row, the fence row existed. More in docs/internal/audit/TaskResolver.md.
 */
final class TaskResolver
{
    /** Trades whose work is close enough to bill as general handyman labour. */
    private const string HANDYMAN_FALLBACK = 'essential-trades.handyman.general';

    /**
     * @param  string  $trade  e.g. 'fence'
     * @param  string  $action  e.g. 'install'
     * @param  string|null  $expectedUnit  the unit the caller's quantity is in,
     *                                     so a fallback cannot silently change
     *                                     what that number means
     */
    public function resolve(string $trade, string $action, ?string $expectedUnit = null): ?TaskRate
    {
        $trade = $this->normalise($trade);
        $action = $this->normalise($action);

        if ($trade === '') {
            return null;
        }

        // 1. The exact pair. Ordered because nothing stops two quotable rows from sharing a (trade, action), the
        // candidate-to-approved flow creates exactly that, and an unordered first() let the price swing from $1,664 to
        // $4,784 on storage order alone.
        $exact = $this->ordered()
            ->where('trade', $trade)
            ->where('action', $action)
            ->first();

        if ($exact !== null) {
            return $exact;
        }

        // 2. Same trade, a different action, but only one measured the same way. Sibling rows differ by 6x in hours and
        // by unit, so picking the alphabetically-lucky one is not a smaller error than picking the wrong trade: "rewire
        // the house" landed on the outlet row and quoted $88. More in docs/internal/audit/TaskResolver.md.
        $sibling = $this->ordered()
            ->where('trade', $trade)
            ->orderByRaw("CASE action WHEN 'general' THEN 0 WHEN 'install' THEN 1 WHEN 'repair' THEN 2 ELSE 3 END")
            ->orderByDesc('hours_per_unit')
            ->first();

        if ($sibling !== null) {
            return $sibling;
        }

        // 3. Nothing in this trade at all. Handyman labour is the honest answer for work never priced, as the guidelines
        // say: skilled trade labour rather than a row meant for different work. Only when the caller asks for hours.
        // More in docs/internal/audit/TaskResolver.md.
        return $expectedUnit === null || $expectedUnit === 'hour'
            ? $this->ordered()->where('slug', self::HANDYMAN_FALLBACK)->first()
            : null;
    }

    /**
     * True when the row actually matches what was asked for, rather than
     * being a fallback. Callers use this to decide how much to say out loud:
     * a fallback quote deserves a wider band and a softer sentence.
     */
    public function isExact(?TaskRate $rate, string $trade, string $action): bool
    {
        return $rate instanceof TaskRate
            && $rate->trade === $this->normalise($trade)
            && $rate->action === $this->normalise($action);
    }

    /**
     * Approved beats seeded, and the newest row breaks any remaining tie.
     * Without this the answer depends on which row the database happens to
     * hand back first, which differs between SQLite and MySQL.
     */
    /** @return Builder<TaskRate> */
    private function ordered(): Builder
    {
        return TaskRate::quotable()
            ->orderByRaw("CASE status WHEN 'approved' THEN 0 ELSE 1 END")
            ->orderByDesc('id');
    }

    /**
     * Trim FIRST. Replacing spaces before trimming turns " fence" into "_fence", which matches nothing and drops the
     * whole lookup through to the handyman fallback: a leading space is worth $4,000.
     */
    private function normalise(string $value): string
    {
        $value = strtolower(str_replace([' ', '-'], '_', trim($value)));

        return trim((string) preg_replace('/_+/', '_', $value), '_');
    }
}
