<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Campaign;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** The campaigns relation, written once for the models that share it. */
trait HasCampaigns
{
    /** @return HasMany<Campaign, $this> */
    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class);
    }
}
