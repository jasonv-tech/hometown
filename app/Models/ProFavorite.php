<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A pro another pro keeps at hand to refer jobs to, wherever they work (Jason, 30-oct: pros outside a job's area who
 * would still travel for it).
 *
 * @property int $id
 * @property int $user_id
 * @property int $company_id
 * @property-read Company|null $company
 */
class ProFavorite extends Model
{
    protected $fillable = ['user_id', 'company_id'];

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
