<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Override;

class SeoRegionModifier extends Model
{
    protected $fillable = [
        'state_abbr', 'state_name', 'climate_zone',
        'common_housing', 'seasonal_factors', 'regulatory_notes', 'generated_at',
    ];

    public static function forState(string $stateAbbr): ?self
    {
        return static::where('state_abbr', strtoupper($stateAbbr))->first();
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'generated_at' => 'datetime',
        ];
    }
}
