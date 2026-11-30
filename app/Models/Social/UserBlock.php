<?php

declare(strict_types=1);

namespace App\Models\Social;

use App\Models\AbstractModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserBlock extends AbstractModel
{
    protected $table = 'user_blocks';

    protected $fillable = ['blocker_id', 'blocked_id'];

    /** @return BelongsTo<User, $this> */
    public function blocker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocker_id');
    }

    /** @return BelongsTo<User, $this> */
    public function blocked(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_id');
    }
}
