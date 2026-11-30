<?php

declare(strict_types=1);

namespace App\Events\Crm;

use App\Models\ClientInvite;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final readonly class ClientInviteConsumed
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public ClientInvite $invite,
    ) {}
}
