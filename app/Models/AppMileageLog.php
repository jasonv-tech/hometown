<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

/**
 * A mileage log synced from the mobile app. Scoped per user, last-write-wins
 * via `updated_at_ms`.
 */
class AppMileageLog extends AbstractModel
{
    use BelongsToUser;
    use HasPublicId;
    use SoftDeletes;

    public const string PUBLIC_ID_PREFIX = 'mil_';

    protected $table = 'app_mileage_logs';

    protected $fillable = [
        'user_id', 'client_id', 'job_client_id',
        'miles', 'started_at', 'ended_at', 'notes', 'purpose',
        'updated_at_ms',
    ];

    #[Override]
    protected function casts(): array
    {
        return [
            'miles' => 'float',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'updated_at_ms' => 'integer',
        ];
    }
}
