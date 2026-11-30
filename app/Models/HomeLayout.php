<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * The tools a pro keeps on the app's home, in their order.
 *
 * @property int $user_id
 * @property list<string> $tiles
 */
class HomeLayout extends Model
{
    public $incrementing = false;

    protected $primaryKey = 'user_id';

    protected $fillable = ['user_id', 'tiles'];

    #[Override]
    protected function casts(): array
    {
        return ['tiles' => 'array'];
    }
}
