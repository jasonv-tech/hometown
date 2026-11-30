<?php

declare(strict_types=1);

namespace App\Events\Crm;

use App\Models\Quote;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final readonly class QuoteApproved
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public Quote $quote,
    ) {}
}
