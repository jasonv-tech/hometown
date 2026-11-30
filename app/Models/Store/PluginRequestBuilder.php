<?php

declare(strict_types=1);

namespace App\Models\Store;

use Illuminate\Database\Eloquent\Model;

/**
 * A developer who said they will build a request.
 *
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string $email
 * @property string|null $link
 * @property string|null $note
 */
class PluginRequestBuilder extends Model
{
    protected $fillable = ['slug', 'name', 'email', 'link', 'note'];
}
