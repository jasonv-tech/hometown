<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Override;

/** A region a quote can be priced in: its currency, language and time zone (E2). */
class PricingRegion extends Model
{
    protected $fillable = [
        'code', 'country_code', 'name', 'currency', 'default_locale', 'default_timezone',
        'research_region', 'labor_multiplier', 'status',
    ];

    #[Override]
    protected function casts(): array
    {
        return ['labor_multiplier' => 'float'];
    }
}
