<?php

declare(strict_types=1);

namespace App\Models\Social;

use App\Models\AbstractModel;
use App\Models\Concerns\BelongsToUser;
use App\Models\Project;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfilePinnedProject extends AbstractModel
{
    use BelongsToUser;

    protected $table = 'profile_pinned_projects';

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
