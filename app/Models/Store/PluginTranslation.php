<?php

declare(strict_types=1);

namespace App\Models\Store;

use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * A plugin's card in one language.
 *
 * @property int $plugin_id
 * @property string $locale
 * @property string $name
 * @property string $tagline
 * @property string $description_md
 * @property array<string, string>|null $texts
 */
class PluginTranslation extends Model
{
    protected $fillable = ['plugin_id', 'locale', 'name', 'tagline', 'description_md', 'texts'];

    #[Override]
    protected function casts(): array
    {
        return ['texts' => 'array'];
    }
}
