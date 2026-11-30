<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

/**
 * Receipt synced from the mobile app: metadata plus the photo backing it.
 * Scoped per user, last-write-wins via `updated_at_ms`.
 */
class AppReceipt extends AbstractModel
{
    use BelongsToUser;
    use HasPublicId;
    use SoftDeletes;

    public const string PUBLIC_ID_PREFIX = 'rcp_';

    protected $table = 'app_receipts';

    protected $fillable = [
        'user_id', 'client_id', 'job_client_id',
        'vendor', 'total_cents', 'items', 'category', 'notes', 'captured_at',
        'updated_at_ms',
    ];

    /** @return MorphMany<JobPhoto, $this> */
    public function photos(): MorphMany
    {
        return $this->morphMany(JobPhoto::class, 'subject');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'total_cents' => 'float',
            'items' => 'array',
            'captured_at' => 'datetime',
            'updated_at_ms' => 'integer',
        ];
    }
}
