<?php

declare(strict_types=1);

namespace App\Models\Social;

use App\Models\AbstractModel;
use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Reaction extends AbstractModel
{
    use BelongsToUser;

    public const array KINDS = ['like', 'love', 'laugh', 'helpful', 'support', 'celebrate', 'wow'];

    protected $table = 'reactions';

    /** @return MorphTo<Model, $this> */
    public function reactable(): MorphTo
    {
        return $this->morphTo();
    }
}
