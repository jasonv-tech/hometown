<?php

// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT
// Generated from the Hometown API contract 2026-10-05. Do not edit.

declare(strict_types=1);

namespace Hometown\Estimator\Resources;

use Hometown\Estimator\Http\Operation;
use Hometown\Estimator\Http\Transport;
use Hometown\Estimator\Types;

/**
 * Calls on appointments.
 *
 * @api
 *
 * @phpstan-import-type Appointment from Types
 * @phpstan-import-type AppointmentList from Types
 * @phpstan-import-type WriteAppointment from Types
 */
final readonly class AppointmentsResource
{
    public function __construct(private Transport $transport) {}

    /**
     * Cancel an appointment.
     *
     * Cancels it as the pro. Needs the `schedule:write` scope.
     *
     * @param  array{timeout?: float}  $options
     */
    public function cancel(string $id, array $options = []): void
    {
        $this->transport->request(new Operation(
            method: 'DELETE',
            path: '/appointments/{id}',
            pathParams: ['id' => $id],
        ), $options);
    }

    /**
     * Book an appointment.
     *
     * Refused with 409 slot_unavailable outside the working hours or over another booking. Needs the
     * `schedule:write` scope.
     *
     * @param  WriteAppointment  $body
     * @param  array{timeout?: float}  $options
     * @return Appointment
     */
    public function create(array $body, array $options = []): array
    {
        /** @var Appointment $answer */
        $answer = $this->transport->request(new Operation(
            method: 'POST',
            path: '/appointments',
            body: $body,
        ), $options);

        return $answer;
    }

    /**
     * Get an appointment.
     *
     * One appointment. Needs the `schedule:read` scope.
     *
     * @param  array{timeout?: float}  $options
     * @return Appointment
     */
    public function retrieve(string $id, array $options = []): array
    {
        /** @var Appointment $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/appointments/{id}',
            pathParams: ['id' => $id],
        ), $options);

        return $answer;
    }

    /**
     * List appointments.
     *
     * The company's appointments, newest first. Needs the `schedule:read` scope.
     *
     * @param  array{timeout?: float}  $options
     * @return AppointmentList
     */
    public function list(?int $limit = null, ?string $startingAfter = null, array $options = []): array
    {
        /** @var AppointmentList $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/appointments',
            query: ['limit' => $limit, 'starting_after' => $startingAfter],
        ), $options);

        return $answer;
    }

    /**
     * Update an appointment.
     *
     * Changes the details or the contact phone. Needs the `schedule:write` scope.
     *
     * @param  array{timeout?: float}  $options
     * @return Appointment
     */
    public function update(string $id, array $options = []): array
    {
        /** @var Appointment $answer */
        $answer = $this->transport->request(new Operation(
            method: 'PATCH',
            path: '/appointments/{id}',
            pathParams: ['id' => $id],
        ), $options);

        return $answer;
    }
}
