<?php

declare(strict_types=1);

namespace App\Actions\Appointments;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\User;
use App\Notifications\AppointmentNotifier;
use App\Services\GoogleCalendarService;

/** Books a job a call produced: the customer and the pro hear about it, and it lands on the pro's Google Calendar. */
final readonly class CreateAppointmentAction
{
    public function __construct(
        private AppointmentNotifier $notifications,
        private GoogleCalendarService $calendar,
    ) {}

    /** @param array<string, mixed> $appointmentData */
    public function execute(array $appointmentData, User $customer, Company $company): Appointment
    {
        $appointment = new Appointment;
        $appointment->fill([...$appointmentData, 'user_id' => $customer->id, 'company_id' => $company->id])->save();

        $this->notifications->notifyNewService($appointment);
        $owner = $company->owner;
        if ($owner instanceof User) {
            $this->calendar->createEvent($owner, $appointment);
        }

        return $appointment->refresh();
    }
}
