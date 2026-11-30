<?php

declare(strict_types=1);

namespace App\Events\Support;

use App\Models\SupportMessage;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final readonly class SupportMessageReplied
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public SupportMessage $message,
    ) {}
}
