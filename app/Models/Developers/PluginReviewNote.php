<?php

declare(strict_types=1);

namespace App\Models\Developers;

use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * A reviewer's note on a submission: for the developer, or internal to the team.
 *
 * @property int $plugin_submission_id
 * @property int|null $author_id
 * @property string $body
 * @property string $visibility
 */
class PluginReviewNote extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['plugin_submission_id', 'author_id', 'body', 'visibility'];

    #[Override]
    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
