<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Appointment;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** The appointments relation, written once for the models that share it. */
trait HasAppointments
{
    /** @return HasMany<Appointment, $this> */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}
