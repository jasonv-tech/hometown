<?php

declare(strict_types=1);

namespace App\Events\Gamification;

use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

final readonly class XpAwarded
{
    use Dispatchable;

    public function __construct(
        public User $user,
    ) {}
}
