<?php

declare(strict_types=1);

namespace App\Actions\Store;

use App\Models\Company;
use App\Models\SpecialtySubtype;

/**
 * Sets a company's trades from the app's trade slugs (painting, plumbing…), so customer search matches it. An
 * empty or unknown set is never synced: that would drop the company from search.
 */
final readonly class SyncCompanyTradesAction
{
    private const array TRADE_ALIASES = ['carpentry' => 'carpenter'];

    /**
     * @param  array<array-key, mixed>  $slugs
     * @return int how many subtypes the company now has; 0 when nothing was synced
     */
    public function execute(Company $company, array $slugs): int
    {
        $wanted = collect($slugs)
            ->map(static fn (mixed $s): string => str_replace(['_', '-'], ' ', strtolower(trim(is_scalar($s) ? (string) $s : ''))))
            ->map(static fn (string $s): string => self::TRADE_ALIASES[$s] ?? $s)
            ->filter()
            ->values();
        if ($wanted->isEmpty()) {
            return 0;
        }

        $ids = SpecialtySubtype::query()->with('specialty')->get()
            ->filter(static function (SpecialtySubtype $sub) use ($wanted): bool {
                $subName = strtolower((string) $sub->name);
                $specName = strtolower((string) ($sub->specialty->name ?? ''));

                return $wanted->contains(static fn (string $w): bool => str_contains($subName, $w) || str_contains($specName, $w));
            })
            ->pluck('id')->all();
        if ($ids !== []) {
            $company->specialtySubtypes()->sync($ids);
        }

        return count($ids);
    }
}
