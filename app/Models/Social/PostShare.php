<?php

declare(strict_types=1);

namespace App\Models\Social;

use App\Models\AbstractModel;
use App\Models\Concerns\BelongsToPost;
use App\Models\Concerns\BelongsToUser;

class PostShare extends AbstractModel
{
    use BelongsToPost;
    use BelongsToUser;

    protected $table = 'post_shares';
}
