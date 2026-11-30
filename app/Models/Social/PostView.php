<?php

declare(strict_types=1);

namespace App\Models\Social;

use App\Models\AbstractModel;
use Override;

class PostView extends AbstractModel
{
    protected $table = 'post_views';

    #[Override]
    protected function casts(): array
    {
        return [
            'seen_at' => 'datetime',
        ];
    }
}
