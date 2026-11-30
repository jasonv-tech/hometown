<?php

declare(strict_types=1);

namespace App\Models\Forum;

use App\Contracts\Moderation\Moderated;
use App\Models\AbstractModel;
use App\Models\Concerns\BelongsToAuthor;
use App\Models\Concerns\Moderatable;
use App\Models\Concerns\Reactable;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A topic or a post in the forum: written by someone, moderated, reacted to, and soft-deleted. */
abstract class ForumEntry extends AbstractModel implements Moderated
{
    use BelongsToAuthor;
    use Moderatable;
    use Reactable;
    use SoftDeletes;
}
