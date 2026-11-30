<?php

declare(strict_types=1);

namespace App\Models\Google;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Override;

/**
 * The profile's average and count as Google gives them; never computed from the mirror.
 *
 * @property int $connection_id
 * @property float $average_rating
 * @property int $total_review_count
 * @property Carbon $fetched_at
 * @property Carbon $expires_at
 */
class GoogleRatingSnapshot extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'connection_id';

    protected $fillable = ['connection_id', 'average_rating', 'total_review_count', 'fetched_at', 'expires_at'];

    #[Override]
    protected function casts(): array
    {
        return ['average_rating' => 'float', 'total_review_count' => 'integer', 'fetched_at' => 'datetime', 'expires_at' => 'datetime'];
    }
}
