<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Support\Timezone;
use App\Support\Typed;
use Illuminate\Support\Facades\DB;

/**
 * "INV-2026-0007": a business's paperwork is numbered from 0001 each year, the year where the business is (an invoice
 * made on December 31 at 7 p.m. in Mississippi belongs to that year, not to the next one in UTC). More in
 * docs/internal/audit/NumbersItsPaperwork.md.
 */
trait NumbersItsPaperwork
{
    protected static function nextPaperworkNumber(string $prefix, int $companyId): string
    {
        DB::table('companies')->where('id', $companyId)->lockForUpdate()->first();

        $year = now(Timezone::BUSINESS)->format('Y');
        $stem = "{$prefix}-{$year}-";

        // A locking read, so the second in line sees the number the first just took.
        $highest = static::query()
            ->where('company_id', $companyId)
            ->where('number', 'like', $stem.'%')
            ->lockForUpdate()
            ->pluck('number')
            ->map(static fn (mixed $number): int => (int) substr(Typed::string($number), strlen($stem)))
            ->max();

        return sprintf('%s%04d', $stem, Typed::int($highest) + 1);
    }
}
