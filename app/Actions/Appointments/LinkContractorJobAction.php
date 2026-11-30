<?php

declare(strict_types=1);

namespace App\Actions\Appointments;

use App\Models\AppJob;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\Listing;

/** Gives the pro's app job this appointment's id, once per pro and appointment, so both apps open the same live tracking. */
final class LinkContractorJobAction
{
    public function execute(Appointment $appointment): void
    {
        $owner = $appointment->company_id === null ? null : Company::query()->whereKey($appointment->company_id)->value('owner_id');
        if (! is_int($owner)) {
            return;
        }

        AppJob::query()->updateOrCreate(['user_id' => $owner, 'appointment_id' => $appointment->id], [
            'status' => 'scheduled',
            'service_title' => $appointment->service_title ?? $this->listingTitle($appointment) ?? 'Appointment',
            'service_description' => $appointment->service_description,
            'address' => $appointment->service_address ?? $appointment->details ?? $this->metaAddress($appointment),
            'scheduled_at' => $appointment->scheduled_at,
            'updated_at_ms' => now()->valueOf(),
        ]);
    }

    private function listingTitle(Appointment $appointment): ?string
    {
        $title = $appointment->listing_id === null ? null : Listing::query()->whereKey($appointment->listing_id)->value('title');

        return is_string($title) ? $title : null;
    }

    private function metaAddress(Appointment $appointment): ?string
    {
        $address = $appointment->metaText('address');

        return $address === '' ? null : $address;
    }
}
