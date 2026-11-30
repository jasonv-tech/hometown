<?php

declare(strict_types=1);

namespace App\Models\Store;

use App\Models\Concerns\BelongsToPlugin;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * The stars a pro gave a plugin they use, one rating per pro and plugin.
 *
 * @property int $id
 * @property int $plugin_id
 * @property int $user_id
 * @property int $stars
 */
class PluginRating extends Model
{
    use BelongsToPlugin;

    protected $fillable = ['plugin_id', 'user_id', 'stars'];

    #[Override]
    protected function casts(): array
    {
        return ['stars' => 'integer'];
    }
}
