<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

/**
 * An invoice synced from the mobile app. Scoped per user, last-write-wins via
 * `updated_at_ms`.
 */
class AppInvoice extends AbstractModel
{
    use BelongsToUser;
    use HasPublicId;
    use SoftDeletes;

    public const string PUBLIC_ID_PREFIX = 'inv_';

    protected $table = 'app_invoices';

    protected $fillable = [
        'user_id', 'client_id', 'job_client_id', 'customer_client_id',
        'status', 'total_cents', 'items', 'pdf_url',
        'tax_rate', 'discount_cents', 'notes', 'due_at',
        'updated_at_ms', 'sent_at', 'paid_at',
    ];

    #[Override]
    protected function casts(): array
    {
        return [
            'total_cents' => 'float',
            'items' => 'array',
            'tax_rate' => 'float',
            'discount_cents' => 'float',
            'updated_at_ms' => 'integer',
            'sent_at' => 'datetime',
            'paid_at' => 'datetime',
            'due_at' => 'datetime',
        ];
    }
}
