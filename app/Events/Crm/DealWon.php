<?php

declare(strict_types=1);

namespace App\Events\Crm;

use App\Models\Deal;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final readonly class DealWon
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public Deal $deal,
    ) {}
}
