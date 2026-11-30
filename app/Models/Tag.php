<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

class Tag extends Model
{
    protected $fillable = ['name'];

    /** @return MorphToMany<Listing, $this> */
    public function listings(): MorphToMany
    {
        return $this->morphedByMany(Listing::class, 'taggable');
    }
}
