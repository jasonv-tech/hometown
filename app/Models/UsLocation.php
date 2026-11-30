<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Override;

class UsLocation extends Model
{
    protected $fillable = [
        'city', 'state_name', 'state_abbr', 'zipcode',
        'latitude', 'longitude', 'population', 'county', 'city_slug',
    ];

    /**
     * A ZIP as a place: "Biloxi, MS 39531" when the table has its town, "ZIP 39531" when it
     * has not. The table keeps one ZIP per town, for the city pages, so most ZIPs are not in it.
     */
    public static function describe(string $zip): string
    {
        $town = self::where('zipcode', $zip)->first(['city', 'state_abbr']);

        return $town !== null ? "{$town->city}, {$town->state_abbr} {$zip}" : "ZIP {$zip}";
    }

    /** @return HasMany<SeoPage, $this> */
    public function seoPages(): HasMany
    {
        return $this->hasMany(SeoPage::class);
    }

    #[Override]
    protected static function booted(): void
    {
        static::creating(function (self $location): void {
            if (($location->city_slug ?? '') === '') {
                $location->city_slug = Str::slug($location->city);
            }
        });
    }

    /** @return Attribute<string, never> */
    protected function urlSegment(): Attribute
    {
        return Attribute::make(get: fn (): string => $this->city_slug.'-'.strtolower($this->state_abbr));
    }

    /** @param Builder<static> $query */
    #[Scope]
    protected function inState(Builder $query, string $stateAbbr): void
    {
        $query->where('state_abbr', strtoupper($stateAbbr));
    }

    /** @param Builder<static> $query */
    #[Scope]
    protected function topCities(Builder $query, int $limit = 500): void
    {
        $query->orderByDesc('population')
            ->orderBy('city')
            ->limit($limit);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'population' => 'integer',
        ];
    }
}
