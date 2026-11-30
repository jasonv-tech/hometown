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
 * Calls on events.
 *
 * @api
 *
 * @phpstan-import-type EventList from Types
 * @phpstan-import-type EventWithDeliveries from Types
 * @phpstan-import-type RedeliverEvent from Types
 * @phpstan-import-type Redelivery from Types
 */
final readonly class EventsResource
{
    public function __construct(private Transport $transport) {}

    /**
     * Get an event and its deliveries.
     *
     * The event as receivers got it, and every delivery attempt with what the endpoint answered.
     *
     * @param array{timeout?: float} $options
     *
     * @return EventWithDeliveries
     */
    public function retrieve(string $id, array $options = []): array
    {
        /** @var EventWithDeliveries $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/events/{id}',
            pathParams: ['id' => $id],
        ), $options);

        return $answer;
    }

    /**
     * List events, newest first.
     *
     * Events of the key's environment from the last 30 days.
     *
     * @param array{timeout?: float} $options
     *
     * @return EventList
     */
    public function list(?int $limit = null, ?string $startingAfter = null, ?string $type = null, array $options = []): array
    {
        /** @var EventList $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/events',
            query: ['limit' => $limit, 'starting_after' => $startingAfter, 'type' => $type],
        ), $options);

        return $answer;
    }

    /**
     * Send an event again.
     *
     * Sends the event again with the same body and Hometown-Event-Id. By default it goes to every
     * active endpoint that listens to its type. With endpoint, it goes only to that endpoint, if it is
     * active. An event older than 30 days answers 422 event_not_redeliverable, or 404 not_found once
     * it has been deleted.
     *
     * @param RedeliverEvent|null $body
     * @param array{timeout?: float} $options
     *
     * @return Redelivery
     */
    public function redeliver(string $id, ?array $body = null, array $options = []): array
    {
        /** @var Redelivery $answer */
        $answer = $this->transport->request(new Operation(
            method: 'POST',
            path: '/events/{id}/redeliver',
            pathParams: ['id' => $id],
            body: $body,
        ), $options);

        return $answer;
    }
}
