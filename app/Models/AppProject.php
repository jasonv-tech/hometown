<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AppProject extends Model
{
    use BelongsToUser;

    protected $fillable = ['user_id', 'title', 'description', 'status'];

    /** @return HasMany<AppProjectStep, $this> */
    public function steps(): HasMany
    {
        return $this->hasMany(AppProjectStep::class, 'project_id')
            ->orderBy('position');
    }
}
