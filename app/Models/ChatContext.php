<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToThread;
use Illuminate\Database\Eloquent\Model;
use Override;

class ChatContext extends Model
{
    use BelongsToThread;

    public $timestamps = false;

    protected $fillable = ['thread_id', 'role', 'content', 'created_at'];

    #[Override]
    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
