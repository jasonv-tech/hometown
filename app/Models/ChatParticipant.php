<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToThread;
use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Override;

class ChatParticipant extends Model
{
    use BelongsToThread;
    use BelongsToUser;

    protected $fillable = ['thread_id', 'user_id', 'joined_at'];

    #[Override]
    protected function casts(): array
    {
        return ['joined_at' => 'datetime'];
    }
}
