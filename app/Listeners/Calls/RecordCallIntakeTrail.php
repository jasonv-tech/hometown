<?php

declare(strict_types=1);

namespace App\Listeners\Calls;

use App\Events\Calls\CallBookedFromIntake;
use App\Models\CallIntakeEvent;

class RecordCallIntakeTrail
{
    public function handle(CallBookedFromIntake $event): void
    {
        CallIntakeEvent::record(
            CallIntakeEvent::TYPE_COMMIT,
            $event->rep->id,
            $event->draft?->id,
            [
                'appointment_id' => $event->appointment->id,
                'listing_id' => $event->appointment->listing_id,
                'company_id' => $event->appointment->company_id,
                'source' => $event->appointment->source,
                'scheduled_at' => $event->appointment->scheduled_at?->toIso8601String(),
            ],
        );
    }
}
