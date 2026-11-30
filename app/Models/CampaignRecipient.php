<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToCustomer;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

class CampaignRecipient extends AbstractModel
{
    use BelongsToCustomer;

    protected $guarded = [];

    /** @return BelongsTo<Campaign, $this> */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'event_payload' => 'array',
            'sent_at' => 'datetime',
        ];
    }
}
