<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Override;

class Payout extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'user_id', 'amount', 'currency',
        'period_start', 'period_end', 'status',
        'processed_at', 'provider_ref', 'notes',
    ];

    #[Override]
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'period_start' => 'date',
            'period_end' => 'date',
            'processed_at' => 'datetime',
        ];
    }
}
