<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasMorphMap;
use Illuminate\Database\Eloquent\Model;

/**
 * Abstract base model providing consistent defaults across the application. All application models should extend this
 * class rather than Eloquent's Model directly, except User which must extend Authenticatable. More in
 * docs/internal/audit/AbstractModel.md.
 */
abstract class AbstractModel extends Model
{
    use HasMorphMap;

    protected $guarded = [];
}
