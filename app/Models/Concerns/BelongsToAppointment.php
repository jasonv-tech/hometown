<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Appointment;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A row about one job, by its appointment_id. */
trait BelongsToAppointment
{
    /** @return BelongsTo<Appointment, $this> */
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }
}
