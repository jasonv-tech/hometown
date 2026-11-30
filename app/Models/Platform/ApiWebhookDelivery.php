<?php

declare(strict_types=1);

namespace App\Models\Platform;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * One attempt to deliver one event to one endpoint: what the receiver answered, or why it could not.
 *
 * @property Carbon|null $next_attempt_at
 * @property Carbon|null $delivered_at
 * @property Carbon|null $created_at
 */
class ApiWebhookDelivery extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['api_event_id', 'endpoint_id', 'attempt', 'status_code', 'response_excerpt', 'error', 'duration_ms', 'next_attempt_at', 'delivered_at'];

    /** @return BelongsTo<ApiEvent, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(ApiEvent::class, 'api_event_id');
    }

    /** @return BelongsTo<ApiWebhookEndpoint, $this> */
    public function endpoint(): BelongsTo
    {
        return $this->belongsTo(ApiWebhookEndpoint::class, 'endpoint_id');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'attempt' => 'integer',
            'status_code' => 'integer',
            'duration_ms' => 'integer',
            'next_attempt_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }
}
