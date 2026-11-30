<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Models\Appointment;

/**
 * A job as the customer's own pages show it: what was booked, when, with whom
 * and for how much. Only these fields reach the page, never the whole row.
 */
final class CustomerAppointmentCard
{
    /** @return array<string, mixed> */
    public static function of(Appointment $appointment): array
    {
        return [
            'id' => $appointment->id,
            'status' => $appointment->status,
            'title' => $appointment->display_service_title,
            'scheduled_at' => $appointment->scheduled_at?->toIso8601String(),
            'price' => $appointment->price,
            // The range the customer was quoted, the figure the chat and the emails gave them.
            'price_min' => $appointment->price_min !== null ? (float) $appointment->price_min : null,
            'price_max' => $appointment->price_max !== null ? (float) $appointment->price_max : null,
            'rating' => $appointment->rating,
            // Taken off the calendar because it didn't happen: said so, not "Cancelled".
            'did_not_happen' => $appointment->didNotHappen(),
            'company' => $appointment->company?->only(['id', 'name', 'logo_url']),
        ];
    }
}
