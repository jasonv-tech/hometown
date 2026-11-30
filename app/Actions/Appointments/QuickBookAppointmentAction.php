<?php

declare(strict_types=1);

namespace App\Actions\Appointments;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\User;
use App\Notifications\AppointmentNotifier;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * One tap from the app's feed books a similar service: a pending request with the pro and a title, its time settled
 * later in the chat. Only a pro verified to take public jobs is booked; null when they are not.
 */
final readonly class QuickBookAppointmentAction
{
    public function __construct(private AppointmentNotifier $notices) {}

    /** @param array{service_title: string, service_description?: string|null, service_intent?: string|null, details?: string|null} $request */
    public function execute(User $customer, User $pro, array $request): ?Appointment
    {
        $company = Company::query()->where('owner_id', $pro->id)->first();
        if ($company === null || ! $pro->canAcceptPublicJobs()) {
            return null;
        }

        $appointment = Appointment::query()->create([
            'user_id' => $customer->id,
            'company_id' => $company->id,
            'status' => 'pending',
            'service_title' => $request['service_title'],
            'service_description' => $request['service_description'] ?? null,
            'service_intent' => $request['service_intent'] ?? 'quick_book',
            'details' => $request['details'] ?? null,
            'ordered_at' => now(),
            'created_by_ai' => false,
        ]);
        $appointment->forceFill(['source' => 'app'])->save();

        try {
            $this->notices->notifyNewService($appointment);
        } catch (Throwable $throwable) {
            Log::warning('quickBook notify failed: '.$throwable->getMessage());
        }

        return $appointment;
    }
}
