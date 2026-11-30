<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Company;
use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

/**
 * How many verified pros of a trade already cover the place a new pro works. The site promises no more than two pros
 * per trade in a service area. This counts them where the promise is kept: approving a pro, by someone who can see the
 * number. More in docs/internal/audit/TradeCoverage.md.
 */
final readonly class TradeCoverage
{
    public function __construct(private GeoDistanceService $geo) {}

    public function coveringCount(Company $candidate): int
    {
        return $this->coveringCounts([$candidate])[$candidate->id] ?? 0;
    }

    /**
     * The same count for a page of candidates, with one look at the verified pros
     * of their trades.
     *
     * @param  iterable<Company>  $candidates
     * @return array<int, int> by company id
     */
    public function coveringCounts(iterable $candidates): array
    {
        $candidates = collect(is_array($candidates) ? $candidates : iterator_to_array($candidates, false))->filter(static fn (Company $candidate): bool => ($candidate->primary_specialty ?? '') !== '');
        if ($candidates->isEmpty()) {
            return [];
        }

        $pros = Company::query()
            ->where('is_active', true)
            ->where('is_admin', false)
            ->whereIn('primary_specialty', $candidates->pluck('primary_specialty')->unique()->values())
            ->whereHas('owner', fn (Builder $owner): Builder => $owner
                ->where('contractor_verification_status', 'verified')
                ->where('contractor_account_status', 'active'))
            ->get(['id', 'primary_specialty', 'zipcode', 'latitude', 'longitude', 'service_radius_km'])
            ->groupBy('primary_specialty');

        return $candidates->mapWithKeys(fn (Company $candidate): array => [
            $candidate->id => ($pros[$candidate->primary_specialty] ?? new EloquentCollection)
                ->filter(fn (Company $pro): bool => $pro->id !== $candidate->id && $this->covers($pro, $candidate))
                ->count(),
        ])->all();
    }

    private function covers(Company $pro, Company $place): bool
    {
        $mapped = array_filter([$pro->latitude, $pro->longitude, $pro->service_radius_km, $place->latitude, $place->longitude], static fn (mixed $v): bool => Typed::float($v) === 0.0) === [];
        if ($mapped) {
            return $this->geo->haversineDistance((float) $place->latitude, (float) $place->longitude, (float) $pro->latitude, (float) $pro->longitude)
                <= (float) $pro->service_radius_km;
        }

        return filled($place->zipcode) && $pro->zipcode === $place->zipcode;
    }
}
