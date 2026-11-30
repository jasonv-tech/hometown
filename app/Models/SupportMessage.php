<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

class SupportMessage extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'ticket_id',
        'user_id',
        'message',
        'is_from_support',
    ];

    /**
     * Get the ticket this message belongs to.
     *
     * @return BelongsTo<SupportTicket, $this>
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(SupportTicket::class, 'ticket_id');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'is_from_support' => 'boolean',
        ];
    }
}
