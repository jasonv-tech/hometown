<?php

declare(strict_types=1);

namespace App\Models;

use Override;

/**
 * A RevenueCat webhook event, by its `event.id`.
 *
 * @see database/migrations/2026_09_23_000006_create_revenuecat_events_table.php
 */
class RevenueCatEvent extends AbstractModel
{
    public $incrementing = false;

    public $timestamps = false;

    protected $table = 'revenuecat_events';

    protected $keyType = 'string';

    protected $fillable = ['id', 'type', 'app_user_id', 'received_at', 'processed_at', 'error'];

    #[Override]
    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }
}
