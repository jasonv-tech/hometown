<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

/**
 * An estimate synced from the mobile app (AI photo estimator output or manual
 * quote). Scoped per user, last-write-wins via `updated_at_ms`.
 */
class AppEstimate extends AbstractModel
{
    use BelongsToUser;
    use HasPublicId;
    use SoftDeletes;

    public const string PUBLIC_ID_PREFIX = 'cest_';

    protected $table = 'app_estimates';

    protected $fillable = [
        'user_id', 'client_id', 'job_client_id', 'customer_client_id',
        'status', 'service_title', 'service_description',
        'labor_total', 'materials_total', 'markup_pct',
        'price_min', 'price_max', 'confidence', 'materials',
        'updated_at_ms', 'sent_at',
    ];

    #[Override]
    protected function casts(): array
    {
        return [
            'labor_total' => 'float',
            'materials_total' => 'float',
            'markup_pct' => 'float',
            'price_min' => 'float',
            'price_max' => 'float',
            'materials' => 'array',
            'updated_at_ms' => 'integer',
            'sent_at' => 'datetime',
        ];
    }
}
