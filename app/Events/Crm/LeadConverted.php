<?php

declare(strict_types=1);

namespace App\Events\Crm;

use App\Models\Deal;
use App\Models\Lead;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final readonly class LeadConverted
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public Lead $lead,
        public Deal $deal,
    ) {}
}
