<?php

declare(strict_types=1);

namespace App\Models\Social;

use App\Models\AbstractModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

class ProfileView extends AbstractModel
{
    protected $table = 'profile_views';

    /** @return BelongsTo<User, $this> */
    public function viewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'viewer_id');
    }

    /** @return BelongsTo<User, $this> */
    public function viewedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'viewed_user_id');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'viewed_at' => 'datetime',
        ];
    }
}
