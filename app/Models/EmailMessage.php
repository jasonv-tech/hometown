<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasSubject;
use Override;

class EmailMessage extends AbstractModel
{
    use BelongsToCompany;
    use HasSubject;

    protected $fillable = [
        'company_id', 'subject_type', 'subject_id',
        'to', 'from', 'provider_message_id',
        'status', 'direction', 'subject_line', 'body',
        'event_history',
    ];

    #[Override]
    protected function casts(): array
    {
        return [
            'event_history' => 'array',
        ];
    }
}
