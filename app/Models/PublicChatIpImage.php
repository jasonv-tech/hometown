<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PublicChatIpImage extends Model
{
    protected $fillable = [
        'ip_address',
        'image_count',
    ];
}
