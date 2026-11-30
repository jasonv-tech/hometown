<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Mail\AdminAppointmentScheduledMail;
use App\Models\Appointment;
use App\Models\User;
use App\Support\TeamInbox;
use App\Support\Typed;
use Exception;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** The booking as the team that dispatches it reads it: the team's inbox and every active sales rep, once each. */
final class TeamBookingEmail
{
    public static function send(Appointment $appointment): void
    {
        try {
            $appointment->loadMissing(['listing', 'package', 'user.defaultAddress', 'company.address', 'company.owner']);
            foreach (self::recipients() as $email) {
                Mail::to($email)->send(new AdminAppointmentScheduledMail($appointment));
                Log::info('Admin appointment email sent', ['appointment_id' => $appointment->id, 'email' => $email]);
            }
        } catch (Exception $exception) {
            Log::error('Admin appointment email failed', ['appointment_id' => $appointment->id, 'error' => $exception->getMessage()]);
        }
    }

    /**
     * Read on every booking, so reps added or removed count at once; a rep who is also in the team's list is written
     * to once, whatever the case of their address.
     *
     * @return list<string>
     */
    private static function recipients(): array
    {
        try {
            $reps = User::query()
                ->where('is_active', true)
                ->where(static fn (QueryBuilder $rep): QueryBuilder => $rep->where('role', 'sales_rep')
                    ->orWhereHas('roles', static fn (QueryBuilder $role): QueryBuilder => $role->where('slug', 'sales_rep')))
                ->pluck('email')
                ->all();
        } catch (Throwable $throwable) {
            Log::warning('[AppointmentNotifier] sales_rep lookup failed; sticking with admin list', ['error' => $throwable->getMessage()]);
            $reps = [];
        }

        $merged = [];
        foreach ([...TeamInbox::addresses(), ...$reps] as $email) {
            $address = Typed::string($email);
            $key = strtolower(trim($address));
            if ($key !== '') {
                $merged[$key] = $address;
            }
        }

        return array_values($merged);
    }
}
