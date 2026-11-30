<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToPermission;
use Illuminate\Database\Eloquent\Model;

class RolePermission extends Model
{
    use BelongsToPermission;

    protected $fillable = ['role_id', 'permission_id'];
}
