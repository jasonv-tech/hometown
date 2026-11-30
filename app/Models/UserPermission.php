<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToPermission;
use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Override;

class UserPermission extends Model
{
    use BelongsToPermission;
    use BelongsToUser;

    protected $fillable = ['user_id', 'permission_id', 'granted'];

    #[Override]
    protected function casts(): array
    {
        return [
            'granted' => 'boolean',
        ];
    }
}
