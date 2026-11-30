<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Meta extends Model
{
    protected $fillable = ['metable_type', 'metable_id', 'key', 'value'];

    /** @return MorphTo<Model, $this> */
    public function metable(): MorphTo
    {
        return $this->morphTo();
    }
}
