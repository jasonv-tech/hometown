<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToThread;
use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Override;

class ChatRead extends Model
{
    use BelongsToThread;
    use BelongsToUser;

    protected $fillable = ['thread_id', 'user_id', 'read_at'];

    #[Override]
    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }
}
