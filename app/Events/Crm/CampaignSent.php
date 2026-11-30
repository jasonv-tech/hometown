<?php

declare(strict_types=1);

namespace App\Events\Crm;

use App\Models\Campaign;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final readonly class CampaignSent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public Campaign $campaign,
    ) {}
}
