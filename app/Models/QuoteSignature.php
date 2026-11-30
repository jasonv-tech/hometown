<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToQuote;
use Override;

class QuoteSignature extends AbstractModel
{
    use BelongsToQuote;

    protected $fillable = [
        'quote_id',
        'signed_by_name', 'signed_by_email',
        'signed_at', 'signed_ip', 'signed_user_agent',
        'image_path', 'hash',
    ];

    #[Override]
    protected function casts(): array
    {
        return [
            'signed_at' => 'datetime',
        ];
    }
}
