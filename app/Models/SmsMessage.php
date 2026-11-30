<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SmsDirection;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasSubject;
use Override;

class SmsMessage extends AbstractModel
{
    use BelongsToCompany;
    use HasSubject;

    protected $fillable = [
        'company_id', 'subject_type', 'subject_id',
        'to', 'from', 'provider_message_id',
        'status', 'direction', 'body',
        'media_urls', 'event_history',
    ];

    #[Override]
    protected function casts(): array
    {
        return [
            'direction' => SmsDirection::class,
            'media_urls' => 'array',
            'event_history' => 'array',
        ];
    }
}
