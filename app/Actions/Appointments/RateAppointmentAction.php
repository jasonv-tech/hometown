<?php

declare(strict_types=1);

namespace App\Actions\Appointments;

use App\Models\Appointment;
use App\Models\Review;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * The customer's rating of a finished job: the stars and words on the
 * appointment, and the business's review. The app, the appointment page and
 * the reviews page all rate through here.
 */
final readonly class RateAppointmentAction
{
    public function execute(int $appointmentId, int $stars, ?string $review, int $customerId): Appointment
    {
        $appointment = Appointment::query()->with(['listing', 'user', 'company', 'package'])->findOrFail($appointmentId);
        // A pro never rates their own business, whichever page the request came from.
        if ($appointment->company !== null && $appointment->company->owner_id === $customerId) {
            throw new AuthorizationException('A pro cannot rate their own job.');
        }

        return DB::transaction(static function () use ($appointment, $stars, $review, $customerId): Appointment {
            // rated_at is not mass assignable, so a plain update() would drop it.
            $appointment->forceFill(['rating' => $stars, 'review' => $review, 'rated_at' => now()])->save();
            if ($appointment->company_id !== null) {
                Review::rateCompany($appointment->company_id, $customerId, $stars, $review);
            }

            return $appointment;
        });
    }
}
