<?php

declare(strict_types=1);

namespace App\Models;

use Override;

/**
 * A processed idempotency key + the cached response, so outbox replays from the
 * mobile app never double-apply a mutation. Pruned after 24h.
 */
class AppIdempotencyKey extends AbstractModel
{
    protected $table = 'app_idempotency_keys';

    protected $fillable = [
        'user_id', 'idempotency_key', 'operation', 'response', 'status_code',
    ];

    #[Override]
    protected function casts(): array
    {
        return [
            'response' => 'array',
            'status_code' => 'integer',
        ];
    }
}
