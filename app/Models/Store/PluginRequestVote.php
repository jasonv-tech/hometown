<?php

declare(strict_types=1);

namespace App\Models\Store;

use Illuminate\Database\Eloquent\Model;

/**
 * One "I want this" on a request. voter is "user:<id>" for an account, a hash of the address otherwise.
 *
 * @property int $id
 * @property string $slug
 * @property string $voter
 */
class PluginRequestVote extends Model
{
    protected $fillable = ['slug', 'voter'];
}
