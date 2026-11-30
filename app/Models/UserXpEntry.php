<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserXpEntry extends Model
{
    protected $table = 'user_xp_entries';

    protected $fillable = ['user_id', 'xp_change', 'source', 'source_id', 'description'];
}
