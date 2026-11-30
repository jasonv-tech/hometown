<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Specialty extends Model
{
    protected $fillable = ['name', 'slug'];

    /** @return HasMany<SpecialtySubtype, $this> */
    public function subtypes(): HasMany
    {
        return $this->hasMany(SpecialtySubtype::class);
    }
}
