<?php

declare(strict_types=1);

namespace App\Events\Calls;

use App\Models\Appointment;
use App\Models\CallDraft;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CallBookedFromIntake
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly Appointment $appointment,
        public readonly User $rep,
        public readonly ?CallDraft $draft = null,
    ) {}
}
