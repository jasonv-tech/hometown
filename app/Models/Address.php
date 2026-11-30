<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

class Address extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'addressable_type', 'addressable_id',
        // A name such as Home or Work
        'label',
        'line1', 'line2',
        'city', 'state', 'country',
        'zipcode',
        'lat', 'lng',
        // ✅ one default per user
        'is_default',
    ];

    /** @return MorphTo<Model, $this> */
    public function addressable(): MorphTo
    {
        return $this->morphTo();
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'lat' => 'decimal:8',
            'lng' => 'decimal:8',
        ];
    }
}
